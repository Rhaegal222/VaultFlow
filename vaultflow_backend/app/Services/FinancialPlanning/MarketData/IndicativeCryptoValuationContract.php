<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use LogicException;

/**
 * Proposed v1 consumer projection; deliberately not an HTTP resource or owned read model.
 * Never resolves a position, fetches data, assigns accounting basis or grants authority.
 */
final class IndicativeCryptoValuationContract
{
    public function project(
        InstrumentVersion $instrument,
        ?string $declaredQuantity,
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
        if ($instrument->assetClass !== 'crypto') {
            throw new InvalidArgumentException('Crypto instrument required.');
        }

        $estimate = (new IndicativeAssetValuationService())->estimate(
            $instrument, $declaredQuantity, $quoteSelection, $reportCurrency, $outputScale,
            $effectiveCutoff, $knowledgeCutoff, $recordedCutoff, $quoteMaxAgeSeconds,
            $fxRequest, $fxSelection, $fxMaxAge,
        );
        $quote = null;
        $fx = null;
        if ($estimate['status'] === 'estimate') {
            $stored = $quoteSelection->candidate;
            if ($stored === null || $stored->quote->price === null || $stored->quote->effectiveAt === null) {
                throw new LogicException('Incomplete estimate evidence.');
            }
            $candidate = $stored->quote;
            $quote = [
                'unit_price' => $candidate->price,
                'currency' => $candidate->currency,
                'effective_at' => self::instant($candidate->effectiveAt),
                'provider_at' => self::instant($candidate->providerAt),
                'published_at' => self::instant($candidate->publishedAt),
                'acquired_at' => self::instant($candidate->acquiredAt),
                'known_at' => self::instant($candidate->knownAt),
                'recorded_at' => self::instant($stored->recordedAt),
            ];
            if ($instrument->currency !== $reportCurrency) {
                $storedFx = $fxSelection?->candidate;
                if ($storedFx === null) {
                    throw new LogicException('Incomplete FX estimate evidence.');
                }
                $rate = $storedFx->rate;
                $fx = [
                    'base_currency' => $rate->baseCurrency,
                    'quote_currency' => $rate->quoteCurrency,
                    'rate' => $rate->rate,
                    'reference_on' => $rate->referenceOn,
                    'effective_at' => self::instant($rate->effectiveAt),
                    'provider_at' => self::instant($rate->providerAt),
                    'published_at' => self::instant($rate->publishedAt),
                    'acquired_at' => self::instant($rate->acquiredAt),
                    'known_at' => self::instant($rate->knownAt),
                    'recorded_at' => self::instant($storedFx->recordedAt),
                ];
            }
        }

        return [
            'schema' => 'indicative_crypto_valuation.v1',
            'status' => $estimate['status'],
            'reason' => $estimate['reason'],
            'quantity' => $declaredQuantity,
            'quantity_status' => $declaredQuantity === null ? 'missing' : 'declared',
            'currency' => $reportCurrency,
            'currency_scale' => $outputScale,
            'effective_cutoff' => self::instant($effectiveCutoff),
            'knowledge_cutoff' => self::instant($knowledgeCutoff),
            'recorded_cutoff' => self::instant($recordedCutoff),
            'estimate_amount' => $estimate['estimate_amount'],
            // String preserves integer precision in JSON/JavaScript clients.
            'estimate_minor' => $estimate['estimate_minor'] === null ? null : (string) $estimate['estimate_minor'],
            'quote_candidate' => $quote,
            'fx_candidate' => $fx,
            'cost_basis_amount' => null,
            'cost_basis_status' => 'owned_basis_not_bound',
            'unrealized_gain_loss_amount' => null,
            'unrealized_gain_loss_pct' => null,
            'qualified_amount' => null,
            'qualified' => false,
            'posting_authority' => false,
        ];
    }

    private static function instant(?DateTimeImmutable $value): ?string
    {
        return $value?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
