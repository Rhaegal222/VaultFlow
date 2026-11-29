<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Fiscal\FiscalQuote;
use App\Data\Fiscal\FiscalStatus;
use App\Data\Reconciliation\MinorAmount;
use App\Services\Fiscal\FiscalRule;
use App\Services\Fiscal\FiscalRuleRegistry;
use App\Services\Fiscal\TaxCalculationService;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class FiscalQuoteTest extends TestCase
{
    private function quote(?int $base = 15000, string $jurisdiction = 'XZ', string $date = '2031-07-01', string $known = '2031-07-01', bool $unknownCost = false): FiscalQuote
    {
        return new FiscalQuote($jurisdiction, (int) substr($date, 0, 4), 'scenario', 'synthetic', 'income', 'example',
            new DateTimeImmutable($date.'T00:00:00Z'), new DateTimeImmutable($known.'T00:00:00Z'), 'EUR', 2,
            $base === null ? null : new MinorAmount($base, 'EUR', 2),
            ['fee' => $unknownCost ? null : new MinorAmount(0, 'EUR', 2)]);
    }

    private function rule(string $version = '1', array $brackets = [['upper' => 10000, 'rateBps' => 1000], ['upper' => null, 'rateBps' => 2500]]): FiscalRule
    {
        return new FiscalRule('synthetic_rule', $version, 'synthetic scenario only', 'XZ', 2031, 'scenario',
            'synthetic', 'income', 'example', 'EUR', 2, new DateTimeImmutable('2031-01-01T00:00:00Z'),
            new DateTimeImmutable('2032-01-01T00:00:00Z'), new DateTimeImmutable('2031-01-02T00:00:00Z'), $brackets);
    }

    public function test_progressive_estimate_exact_boundaries_and_never_qualifies(): void
    {
        $service = new TaxCalculationService(new FiscalRuleRegistry([$this->rule()]));
        foreach ([0 => 0, 10000 => 1000, 15000 => 2250] as $base => $expected) {
            $result = $service->evaluate($this->quote($base));
            self::assertSame(FiscalStatus::Estimated, $result->status);
            self::assertSame($expected, $result->tax?->minor);
            self::assertSame('1', $result->ruleVersion);
            self::assertFalse($result->usableForQualification());
        }
    }

    public function test_missing_and_out_of_scope_inputs_never_become_zero(): void
    {
        $service = new TaxCalculationService(new FiscalRuleRegistry([$this->rule()]));
        foreach ([$this->quote(null), $this->quote(15000, unknownCost: true), $this->quote(date: '2032-01-01'), $this->quote(known: '2031-01-01')] as $quote) {
            $result = $service->evaluate($quote);
            self::assertSame(FiscalStatus::Unknown, $result->status);
            self::assertNull($result->tax);
            self::assertFalse($result->usableForQualification());
        }
        self::assertSame(FiscalStatus::Unsupported, $service->evaluate($this->quote(jurisdiction: 'IT'))->status);
    }

    public function test_ambiguous_versions_require_review_and_duplicate_versions_are_rejected(): void
    {
        $service = new TaxCalculationService(new FiscalRuleRegistry([$this->rule(), $this->rule('2')]));
        self::assertSame(FiscalStatus::RequiresReview, $service->evaluate($this->quote())->status);
        self::assertNull($service->evaluate($this->quote())->tax);
        $this->expectException(InvalidArgumentException::class);
        new FiscalRuleRegistry([$this->rule(), $this->rule()]);
    }

    public function test_half_even_aggregate_rounding_and_integer_limit(): void
    {
        $service = new TaxCalculationService(new FiscalRuleRegistry([$this->rule(brackets: [['upper' => 1, 'rateBps' => 5000], ['upper' => null, 'rateBps' => 5000]])]));
        self::assertSame(0, $service->evaluate($this->quote(1))->tax?->minor);
        self::assertSame(1, $service->evaluate($this->quote(2))->tax?->minor);
        self::assertSame(2, $service->evaluate($this->quote(3))->tax?->minor);
        $full = new TaxCalculationService(new FiscalRuleRegistry([$this->rule(brackets: [['upper' => null, 'rateBps' => 10000]])]));
        self::assertSame(PHP_INT_MAX, $full->evaluate($this->quote(PHP_INT_MAX))->tax?->minor);
    }

    public function test_rule_declared_mandatory_costs_cannot_be_omitted_or_replaced_with_null(): void
    {
        $rule = new FiscalRule('synthetic_cost_rule', '1', 'synthetic scenario only', 'XZ', 2031, 'scenario',
            'synthetic', 'income', 'example', 'EUR', 2, new DateTimeImmutable('2031-01-01T00:00:00Z'),
            new DateTimeImmutable('2032-01-01T00:00:00Z'), new DateTimeImmutable('2031-01-02T00:00:00Z'),
            [['upper' => null, 'rateBps' => 1000]], ['custody', 'fee']);
        $service = new TaxCalculationService(new FiscalRuleRegistry([$rule]));
        $quote = static fn (array $costs): FiscalQuote => new FiscalQuote('XZ', 2031, 'scenario', 'synthetic', 'income', 'example',
            new DateTimeImmutable('2031-07-01T00:00:00Z'), new DateTimeImmutable('2031-07-01T00:00:00Z'), 'EUR', 2,
            new MinorAmount(10000, 'EUR', 2), $costs);

        $omitted = $service->evaluate($quote([]));
        self::assertSame(FiscalStatus::Unknown, $omitted->status);
        self::assertNull($omitted->tax);
        self::assertSame(['custody', 'fee'], $omitted->costAssessment->missingKeys);
        self::assertSame('INCOMPLETE', $omitted->costAssessment->status);

        $unknown = $service->evaluate($quote(['fee' => new MinorAmount(0, 'EUR', 2), 'custody' => null]));
        self::assertSame(FiscalStatus::Unknown, $unknown->status);
        self::assertSame([], $unknown->costAssessment->missingKeys);
        self::assertSame(['custody'], $unknown->costAssessment->unknownKeys);

        $complete = $service->evaluate($quote(['fee' => new MinorAmount(0, 'EUR', 2), 'custody' => new MinorAmount(100, 'EUR', 2)]));
        self::assertSame(FiscalStatus::Estimated, $complete->status);
        self::assertSame(1000, $complete->tax?->minor);
        self::assertSame('DECLARED_COMPLETE', $complete->costAssessment->status);
        self::assertFalse($complete->usableForQualification());

        $legacy = (new TaxCalculationService(new FiscalRuleRegistry([$this->rule()])))->evaluate($quote([]));
        self::assertSame('SCOPE_UNKNOWN', $legacy->costAssessment->status);
        self::assertFalse($legacy->usableForQualification());
    }

    public function test_invalid_bracket_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->rule(brackets: [['upper' => 100, 'rateBps' => 10001], ['upper' => null, 'rateBps' => 1000]]);
    }
}
