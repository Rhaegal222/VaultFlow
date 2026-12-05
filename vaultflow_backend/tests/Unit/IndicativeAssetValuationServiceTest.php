<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\FxRateCandidate;
use App\Services\FinancialPlanning\MarketData\FxRateRequest;
use App\Services\FinancialPlanning\MarketData\FxRateSelection;
use App\Services\FinancialPlanning\MarketData\IndicativeAssetValuationService;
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
}
