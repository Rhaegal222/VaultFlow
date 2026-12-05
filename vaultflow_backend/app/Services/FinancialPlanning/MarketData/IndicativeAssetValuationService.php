<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Data\Reconciliation\MinorAmount;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RoundingMode;

/**
 * Pure estimate over declared long-only quantity and candidate selections.
 * Not an owned position read model, consistent DB snapshot, receipt or accounting authority.
 */
final class IndicativeAssetValuationService
{
    public function estimate(
        InstrumentVersion $instrument,
        ?string $quantity,
        MarketQuoteSelection $quoteSelection,
        string $reportCurrency,
        int $outputScale,
        DateTimeImmutable $effectiveCutoff,
        DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff,
        int $quoteMaxAgeSeconds,
        ?FxRateRequest $fxRequest = null,
        ?FxRateSelection $fxSelection = null,
        ?int $fxMaxAge = null,
    ): array {
        if (! preg_match('/^[A-Z]{3}$/D', $reportCurrency) || $outputScale < 0 || $outputScale > 18
            || $quoteMaxAgeSeconds < 0 || $quoteMaxAgeSeconds > 315360000
            || ($quantity !== null && ! preg_match('/^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $quantity))) {
            throw new InvalidArgumentException('Invalid indicative valuation inputs.');
        }
        $result = [
            'basis' => 'declared_quantity_public_candidates',
            'status' => 'unknown', 'reason' => null, 'currency' => $reportCurrency, 'currency_scale' => $outputScale,
            'source_currency' => $instrument->currency, 'instrument_id' => $instrument->instrumentId,
            'instrument_version' => $instrument->version, 'quantity' => $quantity,
            'quote_capture_id' => $quoteSelection->candidate?->captureId,
            'fx_capture_id' => $fxSelection?->candidate?->captureId,
            'estimate_amount' => null, 'estimate_minor' => null, 'qualified_amount' => null,
            'qualified' => false, 'posting_authority' => false, 'rounding' => 'half_even',
        ];
        $unknown = static fn (string $reason): array => array_replace($result, ['reason' => $reason]);
        $metadata = $instrument->metadata;
        if ($instrument->status !== 'active' || ! in_array($instrument->assetClass, ['equity','etf','crypto'], true)
            || $metadata->quoteConvention !== 'currency_per_unit' || $metadata->quantityScale === null
            || ($metadata->contractMultiplier !== null && bccomp($metadata->contractMultiplier, '1', 18) !== 0)
            || $instrument->effectiveAt > $effectiveCutoff || $instrument->knownAt > $knowledgeCutoff) {
            return $unknown('unsupported_or_incomplete_instrument_terms');
        }
        if ($quantity === null) {
            return $unknown('missing_quantity');
        }
        $fraction = explode('.', $quantity, 2)[1] ?? '';
        if (strlen(rtrim($fraction, '0')) > $metadata->quantityScale) {
            return $unknown('quantity_scale_mismatch');
        }
        $storedQuote = $quoteSelection->candidate;
        $quote = $storedQuote?->quote;
        if ($quoteSelection->status !== 'fresh' || $quoteSelection->freshness !== 'fresh' || $quoteSelection->newerInvalidated
            || $quote === null || $quote->price === null || $quote->quoteType !== 'spot'
            || $quote->instrumentId !== $instrument->instrumentId || $quote->instrumentVersion !== $instrument->version
            || $quote->currency !== $instrument->currency || $quote->effectiveAt === null
            || $quote->effectiveAt < $instrument->effectiveAt || $quote->knownAt < $instrument->knownAt
            || ! preg_match('/^[a-f0-9]{64}$/D', $storedQuote->manifestFingerprint)
            || $storedQuote->recordedAt < $quote->knownAt || $storedQuote->recordedAt > $recordedCutoff
            || $quote->availabilityAt($effectiveCutoff, $knowledgeCutoff, $quoteMaxAgeSeconds) !== 'fresh') {
            return $unknown('quote_not_eligible');
        }
        // Each decimal has <=18 fractional digits; 36 and 54 preserve the entire product.
        $exact = bcmul($quantity, $quote->price, 36);
        if ($instrument->currency === $reportCurrency) {
            if ($fxRequest !== null || $fxSelection !== null || $fxMaxAge !== null) {
                return $unknown('fx_not_applicable');
            }
        } else {
            if ($fxRequest === null || $fxSelection === null || $fxMaxAge === null) {
                return $unknown('missing_fx');
            }
            $storedFx = $fxSelection->candidate;
            $fx = $storedFx?->rate;
            $civil = $fxRequest->referenceOn !== null;
            if ($fxMaxAge < 0 || $fxMaxAge > ($civil ? 36500 : 315360000)) {
                throw new InvalidArgumentException('Invalid FX age bound.');
            }
            if ($fxSelection->status !== 'fresh' || $fx === null
                || $fxRequest->baseCurrency !== $instrument->currency || $fxRequest->quoteCurrency !== $reportCurrency
                || $fx->baseCurrency !== $instrument->currency || $fx->quoteCurrency !== $reportCurrency
                || $storedFx->delivery !== $fxRequest->delivery || $fxRequest->effectiveCutoff != $effectiveCutoff
                || $fxRequest->knowledgeCutoff != $knowledgeCutoff || $fx->knownAt > $knowledgeCutoff
                || $storedFx->recordedAt < $fx->knownAt || $storedFx->recordedAt > $recordedCutoff
                || $fx->referenceOn !== $fxRequest->referenceOn
                || ! preg_match('/^[a-f0-9]{64}$/D', $storedFx->manifestFingerprint)
                || $fx->knownAt > $storedFx->requestedKnowledgeCutoff
                || $fxSelection->ageUnit !== ($civil ? 'days' : 'seconds')) {
                return $unknown('fx_not_eligible');
            }
            if ($civil) {
                $reference = new DateTimeImmutable($fxRequest->referenceOn, new DateTimeZone('UTC'));
                $day = $effectiveCutoff->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);
                $captureDay = $storedFx->requestedEffectiveCutoff->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0);
                if ($fx->effectiveAt !== null || $reference > $captureDay || $reference > $day
                    || $fxSelection->age !== (int) $reference->diff($day)->days || $reference->diff($day)->days > $fxMaxAge) {
                    return $unknown('fx_not_eligible');
                }
            } elseif ($fx->effectiveAt === null || $fx->effectiveAt > $effectiveCutoff
                || $fx->effectiveAt > $storedFx->requestedEffectiveCutoff
                || $fxSelection->age !== $effectiveCutoff->getTimestamp() - $fx->effectiveAt->getTimestamp()
                || $fx->effectiveAt->setTimezone(new DateTimeZone('UTC'))->modify('+'.$fxMaxAge.' seconds') < $effectiveCutoff) {
                return $unknown('fx_not_eligible');
            }
            $exact = bcmul($exact, $fx->rate, 54);
        }
        $rounded = bcround($exact, $outputScale, RoundingMode::HalfEven);
        $minor = bcmul($rounded, '1'.str_repeat('0', $outputScale), 0);
        if (bccomp($minor, (string) PHP_INT_MAX, 0) > 0) {
            return $unknown('minor_amount_overflow');
        }
        $amount = new MinorAmount((int) $minor, $reportCurrency, $outputScale);

        return array_replace($result, ['status' => 'estimate', 'estimate_amount' => $rounded, 'estimate_minor' => $amount->minor]);
    }
}
