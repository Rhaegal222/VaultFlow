<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Fiscal\FiscalCalendar;
use App\Data\Fiscal\FiscalRuleInvalidation;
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

    public function test_content_identity_binds_inputs_rule_and_result_without_claiming_authority(): void
    {
        $rule = $this->rule();
        $service = new TaxCalculationService(new FiscalRuleRegistry([$rule]));
        $first = $service->evaluate($this->quote());
        $replay = $service->evaluate($this->quote());
        self::assertSame($first->quote->fingerprint(), $replay->quote->fingerprint());
        self::assertSame($first->fingerprint(), $replay->fingerprint());
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $first->fingerprint());
        self::assertSame($rule->fingerprint(), $first->ruleFingerprint);
        self::assertSame([$rule->fingerprint()], $first->candidateRuleFingerprints);
        self::assertNull($first->sourceDigest);
        self::assertFalse($first->usableForQualification());
        $changed = $service->evaluate($this->quote(15001));
        self::assertNotSame($first->quote->fingerprint(), $changed->quote->fingerprint());
        self::assertNotSame($first->fingerprint(), $changed->fingerprint());
        $unknown = $service->evaluate($this->quote(null));
        self::assertSame($rule->fingerprint(), $unknown->ruleFingerprint);
        self::assertNotSame($first->fingerprint(), $unknown->fingerprint());
        $differentRule = $this->rule(brackets: [['upper' => null, 'rateBps' => 1500]]);
        self::assertNotSame($rule->fingerprint(), $differentRule->fingerprint());
        $other = (new TaxCalculationService(new FiscalRuleRegistry([$differentRule])))->evaluate($this->quote());
        self::assertSame($first->tax?->minor, $other->tax?->minor);
        self::assertNotSame($first->fingerprint(), $other->fingerprint());
        $differentRule = $this->rule('2');
        $a = (new TaxCalculationService(new FiscalRuleRegistry([$rule, $differentRule])))->evaluate($this->quote());
        $b = (new TaxCalculationService(new FiscalRuleRegistry([$differentRule, $rule])))->evaluate($this->quote());
        self::assertSame(FiscalStatus::RequiresReview, $a->status);
        self::assertCount(2, $a->candidateRuleFingerprints);
        self::assertSame($a->fingerprint(), $b->fingerprint());
        self::assertNull($a->ruleFingerprint);
    }

    public function test_fingerprint_canonicalizes_cost_order_and_known_instant_but_preserves_null_and_offset(): void
    {
        $quote = static fn (array $costs, string $effective = '2031-07-01T00:00:00Z', string $known = '2031-07-01T00:00:00Z'): FiscalQuote =>
            new FiscalQuote('XZ', 2031, 'scenario', 'synthetic', 'income', 'example',
                new DateTimeImmutable($effective), new DateTimeImmutable($known), 'EUR', 2,
                new MinorAmount(PHP_INT_MAX, 'EUR', 2), $costs);
        $costs = ['fee' => new MinorAmount(0, 'EUR', 2), 'custody' => null];
        $first = $quote($costs);
        self::assertSame($first->fingerprint(), $quote(array_reverse($costs, true), known: '2031-07-01T02:00:00+02:00')->fingerprint());
        self::assertNotSame($first->fingerprint(), $quote(['fee' => new MinorAmount(0, 'EUR', 2)])->fingerprint());
        self::assertNotSame($first->fingerprint(), $quote(['fee' => new MinorAmount(0, 'EUR', 2), 'custody' => new MinorAmount(0, 'EUR', 2)])->fingerprint());
        self::assertNotSame($first->fingerprint(), $quote($costs, effective: '2031-07-01T02:00:00+02:00')->fingerprint());
        self::assertNotSame($first->fingerprint(), $quote($costs, known: '2031-07-01T00:00:00.000001Z')->fingerprint());
    }

    public function test_declared_source_digest_changes_rule_identity_and_is_not_verification(): void
    {
        $make = static fn (?string $digest): FiscalRule => new FiscalRule('synthetic_rule', '1', 'synthetic scenario only', 'XZ', 2031,
            'scenario', 'synthetic', 'income', 'example', 'EUR', 2, new DateTimeImmutable('2031-01-01T00:00:00Z'),
            new DateTimeImmutable('2032-01-01T00:00:00Z'), new DateTimeImmutable('2031-01-02T00:00:00Z'),
            [['upper' => null, 'rateBps' => 1000]], sourceDigest: $digest);
        $one = $make(hash('sha256', 'synthetic source A'));
        $two = $make(hash('sha256', 'synthetic source B'));
        self::assertNotSame($one->fingerprint(), $two->fingerprint());
        self::assertNotSame($one->fingerprint(), $make(null)->fingerprint());
        $result = (new TaxCalculationService(new FiscalRuleRegistry([$one])))->evaluate($this->quote());
        self::assertSame($one->sourceDigest, $result->sourceDigest);
        self::assertSame(FiscalStatus::Estimated, $result->status);
        self::assertFalse($result->usableForQualification());
        $this->expectException(InvalidArgumentException::class);
        $make('invalid');
    }

    public function test_explicit_civil_calendar_resolves_year_and_dst_without_client_offset_defaults(): void
    {
        $calendar = new FiscalCalendar('Europe/Rome', 'synthetic-v1');
        $rule = new FiscalRule('calendar_rule', '1', 'synthetic scenario only', 'XZ', 2032,
            'scenario', 'synthetic', 'income', 'example', 'EUR', 2, new DateTimeImmutable('2031-12-31T00:00:00Z'),
            new DateTimeImmutable('2033-01-02T00:00:00Z'), new DateTimeImmutable('2031-12-30T00:00:00Z'),
            [['upper' => null, 'rateBps' => 1000]], calendar: $calendar, civilFrom: '2032-01-01', civilUntil: '2033-01-01');
        $quote = static fn (string $instant, FiscalCalendar $cal, int $year = 2032): FiscalQuote =>
            new FiscalQuote('XZ', $year, 'scenario', 'synthetic', 'income', 'example',
                new DateTimeImmutable($instant), new DateTimeImmutable('2032-12-31T00:00:00Z'), 'EUR', 2,
                new MinorAmount(10000, 'EUR', 2), [], $cal);
        $service = new TaxCalculationService(new FiscalRuleRegistry([$rule]));
        $first = $quote('2031-12-31T23:00:00Z', $calendar);
        $same = $quote('2032-01-01T00:00:00+01:00', $calendar);
        self::assertSame('2032-01-01', $first->civilDate);
        self::assertSame($first->fingerprint(), $same->fingerprint());
        self::assertSame(FiscalStatus::Estimated, $service->evaluate($first)->status);
        self::assertSame('2032-02-29', $quote('2032-02-29T12:00:00Z', $calendar)->civilDate);
        self::assertSame('2032-03-28', $quote('2032-03-27T23:30:00Z', $calendar)->civilDate);
        self::assertSame('2032-03-29', $quote('2032-03-28T22:30:00Z', $calendar)->civilDate);
        self::assertSame(FiscalStatus::Unknown, $service->evaluate($quote('2032-07-01T12:00:00Z', new FiscalCalendar('Europe/Rome', 'synthetic-v2')))->status);
        self::assertSame(FiscalStatus::Unknown, $service->evaluate($quote('2032-12-31T23:00:00Z', $calendar, 2033))->status);
        $this->expectException(InvalidArgumentException::class);
        $quote('2031-12-31T23:00:00Z', $calendar, 2031);
    }

    public function test_review_expiry_and_invalidation_preserve_historical_replay(): void
    {
        $rule = new FiscalRule('temporal_rule', '1', 'synthetic scenario only', 'XZ', 2031,
            'scenario', 'synthetic', 'income', 'example', 'EUR', 2, new DateTimeImmutable('2031-01-01T00:00:00Z'),
            new DateTimeImmutable('2032-01-01T00:00:00Z'), new DateTimeImmutable('2031-01-02T00:00:00Z'),
            [['upper' => null, 'rateBps' => 1000]], reviewUntil: new DateTimeImmutable('2031-08-01T00:00:00Z'));
        $old = new TaxCalculationService(new FiscalRuleRegistry([$rule]));
        $event = new FiscalRuleInvalidation($rule->fingerprint(), new DateTimeImmutable('2031-07-15T00:00:00Z'), 'synthetic_withdrawal');
        $new = new TaxCalculationService(new FiscalRuleRegistry([$rule], [$event]));
        $before = $this->quote(known: '2031-07-14');
        self::assertSame($old->evaluate($before)->fingerprint(), $new->evaluate($before)->fingerprint());
        $expired = $old->evaluate($this->quote(known: '2031-08-01'));
        self::assertSame(FiscalStatus::Unknown, $expired->status);
        self::assertNull($expired->tax);
        self::assertSame(['rule_review_window_expired'], $expired->limitations);
        $withdrawn = $new->evaluate($this->quote(known: '2031-07-15'));
        self::assertSame(FiscalStatus::Unknown, $withdrawn->status);
        self::assertNull($withdrawn->tax);
        self::assertSame($event->fingerprint(), $withdrawn->invalidation?->fingerprint());
        self::assertSame($rule->fingerprint(), $withdrawn->ruleFingerprint);
        self::assertFalse($withdrawn->usableForQualification());
        $this->expectException(InvalidArgumentException::class);
        new FiscalRuleRegistry([$rule], [$event, $event]);
    }

    public function test_invalid_civil_date_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        FiscalCalendar::validateDate('2031-02-29');
    }

    public function test_invalid_bracket_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->rule(brackets: [['upper' => 100, 'rateBps' => 10001], ['upper' => null, 'rateBps' => 1000]]);
    }
}
