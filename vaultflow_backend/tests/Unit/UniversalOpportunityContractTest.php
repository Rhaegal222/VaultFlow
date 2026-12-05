<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Opportunities\DomainPlugin;
use App\Services\FinancialPlanning\Opportunities\OpportunityDefinition;
use App\Services\FinancialPlanning\Opportunities\OutcomeDimension;
use App\Services\FinancialPlanning\Opportunities\OutcomeEstimate;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class UniversalOpportunityContractTest extends TestCase
{
    private function at(string $value = '2020-06-01T12:00:00Z'): DateTimeImmutable
    {
        return new DateTimeImmutable($value);
    }

    private function definition(string $id = 'a', string $baseline = 'b', string $scope = 'c',
        string $end = '2021-06-01T00:00:00Z', string $expiry = '2020-06-02T00:00:00Z'): OpportunityDefinition
    {
        return new OpportunityDefinition('synthetic-process-efficiency', $id, 'v1', str_repeat('a', 64),
            str_repeat($baseline, 64), str_repeat($scope, 64), $this->at(), $this->at($expiry),
            $this->at('2020-06-02T00:00:00Z'), $this->at($end));
    }

    private function money(string $currency = 'EUR', int $scale = 2, string $direction = 'higher',
        string $method = 'v1', string $scenario = 'd'): OutcomeDimension
    {
        return new OutcomeDimension('incremental-net-benefit', 'money', $currency, $scale, $direction,
            $method, str_repeat($scenario, 64));
    }

    public function test_arbitrary_noninvestment_plugin_returns_typed_declared_outcomes_without_goal(): void
    {
        $plugin = new class implements DomainPlugin
        {
            public function domain(): string { return 'synthetic-process-efficiency'; }

            public function estimate(OpportunityDefinition $definition, OutcomeDimension $dimension,
                DateTimeImmutable $asOf): OutcomeEstimate
            {
                return new OutcomeEstimate($definition, $dimension, $asOf, 10, 20, 30);
            }
        };
        $definition = $this->definition();
        self::assertSame($definition->domain, $plugin->domain());
        $hours = new OutcomeDimension('time-saved', 'hours', null, 0, 'higher', 'v1', str_repeat('d', 64));
        $estimate = $plugin->estimate($definition, $hours, $this->at());
        self::assertSame($definition, $estimate->definition);
        self::assertSame(20, $estimate->central);
        self::assertSame('incomparable', $estimate->compare(new OutcomeEstimate($definition, $this->money(),
            $this->at(), 10, 20, 30)));
        self::assertSame(1, OpportunityDefinition::SCHEMA_VERSION);
    }

    public function test_currency_scale_horizon_baseline_scope_method_scenario_and_cutoff_are_not_interchangeable(): void
    {
        $left = new OutcomeEstimate($this->definition(), $this->money(), $this->at(), 10, 20, 30);
        foreach ([
            [$this->definition('b'), $this->money('USD'), $this->at()],
            [$this->definition('b'), $this->money(scale: 0), $this->at()],
            [$this->definition('b', end: '2022-06-01T00:00:00Z'), $this->money(), $this->at()],
            [$this->definition('b', baseline: 'e'), $this->money(), $this->at()],
            [$this->definition('b', scope: 'e'), $this->money(), $this->at()],
            [$this->definition('b'), $this->money(method: 'v2'), $this->at()],
            [$this->definition('b'), $this->money(scenario: 'e'), $this->at()],
            [$this->definition('b'), $this->money(direction: 'lower'), $this->at()],
            [$this->definition('b'), $this->money(), $this->at('2020-06-01T12:00:00.000001Z')],
        ] as [$definition, $dimension, $asOf]) {
            $right = new OutcomeEstimate($definition, $dimension, $asOf, 100, 200, 300);
            self::assertSame('incomparable', $left->compare($right));
            self::assertSame('incomparable', $right->compare($left));
        }
    }

    public function test_ranges_preserve_unknown_zero_overlap_and_declared_direction(): void
    {
        $left = new OutcomeEstimate($this->definition(), $this->money(), $this->at(), 10, 20, 30);
        $make = fn (?int $l, ?int $c, ?int $u) => new OutcomeEstimate($this->definition('b'), $this->money(),
            $this->at(), $l, $c, $u);
        self::assertSame('unknown', $left->compare($make(null, null, null)));
        self::assertSame('declared_range_better', $left->compare($make(0, 0, 0)));
        self::assertSame('equal_point', $make(0, 0, 0)->compare($make(0, 0, 0)));
        self::assertSame('overlap', $left->compare($make(30, 40, 50)));
        self::assertSame('declared_range_worse', $left->compare($make(31, 40, 50)));
        self::assertSame('declared_range_better', $make(31, 40, 50)->compare($left));
        $lower = $this->money(direction: 'lower');
        self::assertSame('declared_range_better',
            (new OutcomeEstimate($this->definition(), $lower, $this->at(), -10, -5, 0))
                ->compare(new OutcomeEstimate($this->definition('b'), $lower, $this->at(), 1, 2, 3)));
        $expired = new OutcomeEstimate($this->definition('b', expiry: '2020-06-01T12:00:00Z'), $this->money(),
            $this->at('2020-06-01T12:00:00.000001Z'), 0, 0, 0);
        $later = new OutcomeEstimate($this->definition(), $this->money(), $expired->asOf, 10, 20, 30);
        self::assertSame('unknown', $later->compare($expired));
    }

    public function test_partial_or_reversed_ranges_are_rejected(): void
    {
        foreach ([[null, 0, 0], [1, 0, 2], [0, 2, 1]] as [$l, $c, $u]) {
            try {
                new OutcomeEstimate($this->definition(), $this->money(), $this->at(), $l, $c, $u);
                self::fail('Invalid range accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid declared outcome range.', $exception->getMessage());
            }
        }
    }
}
