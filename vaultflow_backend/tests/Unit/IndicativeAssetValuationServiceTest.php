<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\FxRateRequest;
use App\Services\FinancialPlanning\MarketData\FxRateSelection;
use App\Services\FinancialPlanning\MarketData\IndicativeAssetValuationService;
use App\Services\FinancialPlanning\MarketData\IndicativeCryptoValuationContract;
use App\Services\FinancialPlanning\MarketData\InstrumentMetadata;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\FinancialPlanning\MarketData\MarketQuoteSelection;
use App\Services\FinancialPlanning\MarketData\PointInTimeQuote;
use App\Services\FinancialPlanning\MarketData\StoredFxRateCandidate;
use App\Services\FinancialPlanning\MarketData\StoredMarketQuoteCandidate;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class IndicativeAssetValuationServiceTest extends TestCase
{
    private function date(string $value = '2020-03-02T12:00:00Z'): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function instrument(?string $convention = 'currency_per_unit', string $class = 'equity'): InstrumentVersion
    {
        return new InstrumentVersion('synthetic-unit', 1, $class, 'EUR', 'TEST-A', 'SYN', [], 'active',
            $this->date('2020-01-01'), $this->date('2020-01-02'), 'synthetic',
            new InstrumentMetadata(quoteConvention: $convention, quantityScale: 3));
    }

    private function quote(string $price = '1.005', string $status = 'fresh', int $version = 1): MarketQuoteSelection
    {
        return new MarketQuoteSelection($status, new StoredMarketQuoteCandidate('synthetic-quote', str_repeat('a',64),
            $this->date('2020-03-02T11:01:00Z'), new PointInTimeQuote('synthetic-unit',$version,'synthetic-feed','v1',
                'EUR',$price,$this->date('2020-03-02T11:00:00Z'),null,null,$this->date('2020-03-02T11:00:00Z'),
                $this->date('2020-03-02T11:00:00Z'),'spot')), 'fresh', null, false);
    }

    private function fx(string $base = 'EUR', string $quote = 'USD', string $status = 'fresh'): array
    {
        $request = new FxRateRequest($base,$quote,'historical',$this->date(),$this->date(),'2020-03-02');
        $rate = new FxRateCandidate('synthetic-fx','v1',$base,$quote,'1.25',null,null,null,
            $this->date('2020-03-02T11:00:00Z'),$this->date('2020-03-02T11:00:00Z'),'2020-03-02');
        $selection = new FxRateSelection($status,new StoredFxRateCandidate('synthetic-fx-capture',str_repeat('b',64),
            'historical',$this->date('2020-03-02T11:01:00Z'),$this->date(),$this->date(),$rate),0,'days');

        return [$request,$selection,0];
    }

    private function estimate(?string $quantity = '1', ?MarketQuoteSelection $quote = null, ?InstrumentVersion $instrument = null,
        string $currency = 'EUR', array $fx = [], int $quoteAge = 3600, ?DateTimeImmutable $recorded = null): array
    {
        return (new IndicativeAssetValuationService())->estimate($instrument ?? $this->instrument(),$quantity,
            $quote ?? $this->quote(),$currency,2,$this->date(),$this->date(),$recorded ?? $this->date(),$quoteAge,...$fx);
    }

    public function test_half_even_minor_units_and_known_zero_not_missing(): void
    {
        $result = $this->estimate();
        self::assertSame('estimate',$result['status']);
        self::assertSame('1.00',$result['estimate_amount']);
        self::assertSame(100,$result['estimate_minor']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['posting_authority']);
        self::assertNull($result['qualified_amount']);
        self::assertSame(102,$this->estimate(quote:$this->quote('1.015'))['estimate_minor']);
        self::assertSame(0,$this->estimate('0')['estimate_minor']);
        self::assertSame('missing_quantity',$this->estimate(null)['reason']);
        self::assertNull($this->estimate(null)['estimate_minor']);
    }

    public function test_currency_conversion_rounds_once_after_exact_product(): void
    {
        $result = $this->estimate('3',currency:'USD',fx:$this->fx());
        self::assertSame(377,$result['estimate_minor']); // 3 * 1.005 * 1.25 = 3.76875
        self::assertSame('synthetic-fx-capture',$result['fx_capture_id']);
        self::assertSame('missing_fx',$this->estimate(currency:'USD')['reason']);
        self::assertSame('fx_not_eligible',$this->estimate(currency:'USD',fx:$this->fx('USD','EUR'))['reason']);
        self::assertSame('fx_not_eligible',$this->estimate(currency:'USD',fx:$this->fx(status:'stale'))['reason']);
        self::assertSame('fx_not_applicable',$this->estimate(fx:$this->fx())['reason']);
        self::assertFalse($result['qualified']);
    }

    public function test_signed_64_bit_minor_boundary_after_single_half_even_rounding(): void
    {
        $service = new IndicativeAssetValuationService();
        foreach ([
            ['92233720368547758.065', 'EUR', 2, '92233720368547758.06', 9223372036854775806],
            ['92233720368547758.074', 'EUR', 2, '92233720368547758.07', 9223372036854775807],
            ['92233720368547758.075', 'EUR', 2, null, null],
            ['73786976294838206.456', 'USD', 2, '92233720368547758.07', 9223372036854775807],
            ['73786976294838206.460', 'USD', 2, null, null],
            ['9.223372036854775807', 'EUR', 18, '9.223372036854775807', 9223372036854775807],
            ['9.223372036854775808', 'EUR', 18, null, null],
        ] as [$price, $currency, $scale, $amount, $minor]) {
            $fx = $currency === 'USD' ? $this->fx() : [];
            $result = $service->estimate($this->instrument(), '1', $this->quote($price),
                $currency, $scale, $this->date(), $this->date(), $this->date(), 3600, ...$fx);
            self::assertSame($minor === null ? 'unknown' : 'estimate', $result['status']);
            self::assertSame($minor === null ? 'minor_amount_overflow' : null, $result['reason']);
            self::assertSame($amount, $result['estimate_amount']);
            self::assertSame($minor, $result['estimate_minor']);
            self::assertSame($scale, $result['currency_scale']);
            self::assertNull($result['qualified_amount']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);

            if ($scale === 2) {
                $crypto = $this->cryptoProjection('1', $this->quote($price), $currency, $fx);
                $decoded = json_decode(json_encode($crypto, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
                self::assertSame($result['status'], $decoded['status']);
                self::assertSame($result['reason'], $decoded['reason']);
                self::assertSame($amount, $decoded['estimate_amount']);
                self::assertSame($minor === null ? null : (string) $minor, $decoded['estimate_minor']);
                self::assertNull($decoded['qualified_amount']);
                self::assertFalse($decoded['qualified']);
                self::assertFalse($decoded['posting_authority']);
                if ($minor === null) {
                    self::assertNull($decoded['quote_candidate']);
                    self::assertNull($decoded['fx_candidate']);
                } else {
                    self::assertSame($price, $decoded['quote_candidate']['unit_price']);
                    self::assertSame($currency === 'USD' ? '1.25' : null, $decoded['fx_candidate']['rate'] ?? null);
                }
            }
        }
    }

    public function test_no_stale_ambiguous_mismatched_or_unsupported_valuation(): void
    {
        self::assertSame('quote_not_eligible',$this->estimate(quote:$this->quote(status:'last_good_only'))['reason']);
        self::assertSame('quote_not_eligible',$this->estimate(quote:$this->quote(status:'ambiguous'))['reason']);
        self::assertSame('quote_not_eligible',$this->estimate(quote:$this->quote(version:2))['reason']);
        self::assertSame('quote_not_eligible',$this->estimate(quoteAge:3599)['reason']);
        self::assertSame('quote_not_eligible',$this->estimate(recorded:$this->date('2020-03-02T11:00:30Z'))['reason']);
        self::assertSame('unsupported_or_incomplete_instrument_terms',$this->estimate(instrument:$this->instrument(null))['reason']);
        self::assertSame('unsupported_or_incomplete_instrument_terms',$this->estimate(instrument:$this->instrument(class:'bond'))['reason']);
        self::assertSame('quantity_scale_mismatch',$this->estimate('1.0001')['reason']);
        self::assertSame('minor_amount_overflow',$this->estimate('999999999999999999999999999999')['reason']);
    }

    public function test_malformed_spot_manifest_fingerprint_never_yields_an_indicative_estimate(): void
    {
        $valid = $this->quote();
        $stored = $valid->candidate;
        foreach (['', str_repeat('a', 63), str_repeat('a', 65), str_repeat('A', 64),
            str_repeat('g', 64), str_repeat('a', 64)."\n"] as $fingerprint) {
            $bad = new MarketQuoteSelection('fresh', new StoredMarketQuoteCandidate(
                $stored->captureId, $fingerprint, $stored->recordedAt, $stored->quote), 'fresh', null, false);
            $result = $this->estimate(quote: $bad);
            self::assertSame('unknown', $result['status']);
            self::assertSame('quote_not_eligible', $result['reason']);
            self::assertNull($result['estimate_minor']);
            self::assertNull($result['estimate_amount']);
            self::assertNull($result['qualified_amount']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);

            $crypto = $this->cryptoProjection('1', $bad);
            self::assertSame('unknown', $crypto['status']);
            self::assertSame('quote_not_eligible', $crypto['reason']);
            self::assertNull($crypto['estimate_minor']);
            self::assertNull($crypto['quote_candidate']);
            self::assertNull($crypto['fx_candidate']);
            self::assertFalse($crypto['qualified']);
            self::assertFalse($crypto['posting_authority']);
        }

        // A syntactically valid declared digest permits a diagnostic only, never qualification.
        $result = $this->estimate(quote: $valid);
        self::assertSame('estimate', $result['status']);
        self::assertSame(100, $result['estimate_minor']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['posting_authority']);
    }

    public function test_spot_consumer_keeps_effective_knowledge_and_recorded_cutoffs_independent(): void
    {
        $effective = $this->date('2020-03-02T11:00:00.500000Z');
        $acquired = $this->date('2020-03-02T11:00:00.600000Z');
        $known = $this->date('2020-03-02T11:00:00.700000Z');
        $recorded = $this->date('2020-03-02T11:00:00.800000Z');
        $quote = new PointInTimeQuote('synthetic-unit', 1, 'synthetic-feed', 'v1', 'EUR', '1.005',
            $effective, null, null, $acquired, $known, 'spot');
        $service = new IndicativeAssetValuationService();
        $crypto = new IndicativeCryptoValuationContract();
        foreach ([
            ['2020-03-02T12:00:00.500000Z', '2020-03-02T11:00:00.700000Z', '2020-03-02T11:00:00.800000Z', $recorded, true],
            ['2020-03-02T13:00:00.500000+01:00', '2020-03-02T12:00:00.700000+01:00', '2020-03-02T12:00:00.800000+01:00', $recorded, true],
            ['2020-03-02T12:00:00.500001Z', '2020-03-02T11:00:00.700000Z', '2020-03-02T11:00:00.800000Z', $recorded, false],
            ['2020-03-02T11:00:00.499999Z', '2020-03-02T11:00:00.700000Z', '2020-03-02T11:00:00.800000Z', $recorded, false],
            ['2020-03-02T12:00:00.500000Z', '2020-03-02T11:00:00.699999Z', '2020-03-02T11:00:00.800000Z', $recorded, false],
            ['2020-03-02T12:00:00.500000Z', '2020-03-02T11:00:00.700000Z', '2020-03-02T11:00:00.799999Z', $recorded, false],
            ['2020-03-02T12:00:00.500000Z', '2020-03-02T11:00:00.700000Z', '2020-03-02T11:00:00.800000Z', $this->date('2020-03-02T11:00:00.699999Z'), false],
        ] as [$asOf, $knowledge, $recordedCutoff, $storedAt, $eligible]) {
            $selection = new MarketQuoteSelection('fresh', new StoredMarketQuoteCandidate(
                'synthetic-quote', str_repeat('a', 64), $storedAt, $quote), 'fresh', null, false);
            $cutoffs = [$this->date($asOf), $this->date($knowledge), $this->date($recordedCutoff), 3600];
            $result = $service->estimate($this->instrument(), '1', $selection, 'EUR', 2, ...$cutoffs);
            self::assertSame($eligible ? 'estimate' : 'unknown', $result['status']);
            self::assertSame($eligible ? null : 'quote_not_eligible', $result['reason']);
            self::assertSame($eligible ? 100 : null, $result['estimate_minor']);
            self::assertSame($eligible ? '1.00' : null, $result['estimate_amount']);
            self::assertNull($result['qualified_amount']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);

            $projected = $crypto->project($this->instrument(class: 'crypto'), '1', $selection, 'EUR', 2, ...$cutoffs);
            self::assertSame($result['status'], $projected['status']);
            self::assertSame($result['reason'], $projected['reason']);
            self::assertSame($eligible ? '100' : null, $projected['estimate_minor']);
            self::assertNull($projected['qualified_amount']);
            self::assertFalse($projected['qualified']);
            self::assertFalse($projected['posting_authority']);
            if ($eligible) {
                self::assertSame('2020-03-02T11:00:00.500000Z', $projected['quote_candidate']['effective_at']);
                self::assertSame('2020-03-02T11:00:00.600000Z', $projected['quote_candidate']['acquired_at']);
                self::assertSame('2020-03-02T11:00:00.700000Z', $projected['quote_candidate']['known_at']);
                self::assertSame('2020-03-02T11:00:00.800000Z', $projected['quote_candidate']['recorded_at']);
            } else {
                self::assertNull($projected['quote_candidate']);
            }
        }
    }

    public function test_inconsistent_fx_capture_scope_and_age_are_not_estimates(): void
    {
        [$request, $selection, $maxAge] = $this->fx();
        $stored = $selection->candidate;
        $candidate = fn (string $fingerprint, DateTimeImmutable $effective, DateTimeImmutable $known) =>
            new StoredFxRateCandidate($stored->captureId, $fingerprint, $stored->delivery,
                $stored->recordedAt, $effective, $known, $stored->rate);
        $invalid = [
            new FxRateSelection('fresh', $stored, 0, 'seconds'),
            new FxRateSelection('fresh', $stored, 1, 'days'),
            new FxRateSelection('fresh', $stored, null, 'days'),
            new FxRateSelection('fresh', $candidate('invalid', $this->date(), $this->date()), 0, 'days'),
            new FxRateSelection('fresh', $candidate($stored->manifestFingerprint, $this->date('2020-03-01'), $this->date()), 0, 'days'),
            new FxRateSelection('fresh', $candidate($stored->manifestFingerprint, $this->date(), $this->date('2020-03-02T10:59:59Z')), 0, 'days'),
        ];
        foreach ($invalid as $bad) {
            $result = $this->estimate(currency: 'USD', fx: [$request, $bad, $maxAge]);
            self::assertSame('fx_not_eligible', $result['reason']);
            self::assertNull($result['estimate_minor']);
            self::assertNull($result['qualified_amount']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);
        }
        // A later valuation can legitimately reuse a capture from an earlier request.
        $valid = new FxRateSelection('fresh', $candidate($stored->manifestFingerprint,
            $this->date('2020-03-02T11:00:00Z'), $this->date('2020-03-02T11:00:00Z')), 0, 'days');
        self::assertSame(126, $this->estimate(currency: 'USD', fx: [$request, $valid, $maxAge])['estimate_minor']);
        // Source days are UTC civil dates, not the local date of the original request offset.
        $offsetValid = new FxRateSelection('fresh', $candidate($stored->manifestFingerprint,
            $this->date('2020-03-01T23:30:00-02:00'), $this->date()), 0, 'days');
        self::assertSame(126, $this->estimate(currency: 'USD', fx: [$request, $offsetValid, $maxAge])['estimate_minor']);
        $offsetInvalid = new FxRateSelection('fresh', $candidate($stored->manifestFingerprint,
            $this->date('2020-03-02T00:30:00+02:00'), $this->date()), 0, 'days');
        self::assertSame('fx_not_eligible', $this->estimate(currency: 'USD', fx: [$request, $offsetInvalid, $maxAge])['reason']);
    }

    public function test_instant_fx_checks_original_cutoff_and_exact_freshness_boundary(): void
    {
        $request = new FxRateRequest('EUR', 'USD', 'historical', $this->date(), $this->date());
        $instant = $this->date('2020-03-02T11:59:59.500000Z');
        $rate = new FxRateCandidate('synthetic-fx', 'v1', 'EUR', 'USD', '1.25', $instant, null, null,
            $instant, $instant);
        $make = fn (DateTimeImmutable $captureEffective, int $age, string $unit) => new FxRateSelection('fresh',
            new StoredFxRateCandidate('synthetic-instant', str_repeat('b', 64), 'historical', $this->date(),
                $captureEffective, $this->date(), $rate), $age, $unit);
        self::assertSame(126, $this->estimate(currency: 'USD', fx: [$request, $make($instant, 1, 'seconds'), 1])['estimate_minor']);
        foreach ([
            [$make($instant, 1, 'seconds'), 0],
            [$make($this->date('2020-03-02T11:59:59.499999Z'), 1, 'seconds'), 1],
            [$make($instant, 0, 'seconds'), 1],
            [$make($instant, 1, 'days'), 1],
        ] as [$bad, $age]) {
            $result = $this->estimate(currency: 'USD', fx: [$request, $bad, $age]);
            self::assertSame('fx_not_eligible', $result['reason']);
            self::assertNull($result['estimate_minor']);
            self::assertFalse($result['qualified']);
        }

        // At the exact expiry instant the rate is fresh; one microsecond later it is not.
        foreach ([
            ['2020-03-02T12:00:00.500000Z', 'estimate', 126],
            ['2020-03-02T12:00:00.500001Z', 'unknown', null],
        ] as [$asOf, $status, $minor]) {
            $cutoff = $this->date($asOf);
            $asOfRequest = new FxRateRequest('EUR', 'USD', 'historical', $cutoff, $this->date());
            $result = (new IndicativeAssetValuationService())->estimate($this->instrument(), '1',
                $this->quote(), 'USD', 2, $cutoff, $this->date(), $this->date(), 3601,
                $asOfRequest, $make($instant, 1, 'seconds'), 1);
            self::assertSame($status, $result['status']);
            self::assertSame($minor, $result['estimate_minor']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);
        }
    }

    private function cryptoProjection(?string $quantity, ?MarketQuoteSelection $quote = null,
        string $currency = 'EUR', array $fx = [], string $class = 'crypto'): array
    {
        return (new IndicativeCryptoValuationContract())->project(
            $this->instrument(class: $class), $quantity, $quote ?? $this->quote(), $currency, 2,
            $this->date(), $this->date(), $this->date(), 3600, ...$fx);
    }

    public function test_crypto_consumer_projection_preserves_unknown_and_declared_zero(): void
    {
        $missing = $this->cryptoProjection(null);
        self::assertSame('indicative_crypto_valuation.v1', $missing['schema']);
        self::assertSame('unknown', $missing['status']);
        self::assertSame('missing_quantity', $missing['reason']);
        self::assertSame('missing', $missing['quantity_status']);
        self::assertNull($missing['quantity']);
        self::assertNull($missing['estimate_minor']);
        self::assertNull($missing['quote_candidate']);

        $zero = $this->cryptoProjection('0');
        self::assertSame('estimate', $zero['status']);
        self::assertSame('declared', $zero['quantity_status']);
        self::assertSame('0', $zero['quantity']);
        self::assertSame('0', $zero['estimate_minor']);
        self::assertSame('0.00', $zero['estimate_amount']);
        foreach ([$missing, $zero] as $result) {
            self::assertSame('owned_basis_not_bound', $result['cost_basis_status']);
            self::assertNull($result['cost_basis_amount']);
            self::assertNull($result['unrealized_gain_loss_amount']);
            self::assertNull($result['unrealized_gain_loss_pct']);
            self::assertNull($result['qualified_amount']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);
        }
    }

    public function test_crypto_projection_preserves_json_precision_and_distinct_candidate_times(): void
    {
        $result = $this->cryptoProjection('90071992547409.93', $this->quote('1'));
        $decoded = json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('9007199254740993', $decoded['estimate_minor']);
        self::assertSame('90071992547409.93', $decoded['estimate_amount']);
        self::assertSame('1', $decoded['quote_candidate']['unit_price']);
        self::assertSame('EUR', $decoded['quote_candidate']['currency']);
        self::assertSame('2020-03-02T11:00:00.000000Z', $decoded['quote_candidate']['effective_at']);
        self::assertSame('2020-03-02T11:01:00.000000Z', $decoded['quote_candidate']['recorded_at']);
        self::assertNull($decoded['quote_candidate']['provider_at']);
        self::assertNull($decoded['quote_candidate']['published_at']);
        self::assertSame('2020-03-02T12:00:00.000000Z', $decoded['recorded_cutoff']);
        self::assertNull($decoded['fx_candidate']);
    }

    public function test_crypto_projection_withholds_ineligible_values_and_keeps_civil_fx_distinct(): void
    {
        foreach (['stale', 'ambiguous', 'last_good_only'] as $status) {
            $result = $this->cryptoProjection('2', $this->quote(status: $status));
            self::assertSame('unknown', $result['status']);
            self::assertNull($result['estimate_minor']);
            self::assertNull($result['quote_candidate']);
            self::assertNull($result['fx_candidate']);
        }
        $missing = $this->cryptoProjection('2', currency: 'USD');
        self::assertSame('missing_fx', $missing['reason']);
        self::assertNull($missing['quote_candidate']);
        $reversed = $this->cryptoProjection('2', currency: 'USD', fx: $this->fx('USD', 'EUR'));
        self::assertSame('fx_not_eligible', $reversed['reason']);
        self::assertNull($reversed['fx_candidate']);
        $converted = $this->cryptoProjection('3', currency: 'USD', fx: $this->fx());
        self::assertSame('377', $converted['estimate_minor']);
        self::assertSame('EUR', $converted['fx_candidate']['base_currency']);
        self::assertSame('USD', $converted['fx_candidate']['quote_currency']);
        self::assertSame('2020-03-02', $converted['fx_candidate']['reference_on']);
        self::assertNull($converted['fx_candidate']['effective_at']);
        self::assertFalse($converted['qualified']);
    }

    public function test_crypto_consumer_projection_rejects_non_crypto_instruments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cryptoProjection('1', class: 'equity');
    }
}
