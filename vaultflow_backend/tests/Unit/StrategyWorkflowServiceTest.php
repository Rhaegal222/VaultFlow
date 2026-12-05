<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Strategies\DeclaredStrategyStepEvidence;
use App\Services\FinancialPlanning\Strategies\StrategyPortableDefinition;
use App\Services\FinancialPlanning\Strategies\StrategyWorkflowService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StrategyWorkflowServiceTest extends TestCase
{
    private function definition(): StrategyPortableDefinition
    {
        $first = ['step_key' => 'first', 'type' => 'CHECK', 'amount_source' => 'SURPLUS',
            'custom_amount_minor' => null, 'currency' => null, 'from_alias' => null, 'to_alias' => null, 'fund_alias' => null];
        $second = array_replace($first, ['step_key' => 'second', 'type' => 'TRANSFER',
            'amount_source' => 'CUSTOM', 'custom_amount_minor' => '9007199254740993', 'currency' => 'EUR',
            'from_alias' => 'source_a', 'to_alias' => 'target_b']);
        return StrategyPortableDefinition::parse(json_encode(['schema_version' => 1, 'steps' => [$first, $second]], JSON_THROW_ON_ERROR));
    }

    private function row(string $step = 'first', string $period = '2044-12', ?string $amount = '0',
        string $state = 'checked', int $owner = 42, int $version = 1, ?string $digest = null): DeclaredStrategyStepEvidence
    {
        return new DeclaredStrategyStepEvidence($owner, 'synthetic_strategy', $version,
            $digest ?? hash('sha256', $this->definition()->export()), $period, $step,
            $step === 'second' ? 'CUSTOM' : 'SURPLUS', $amount,
            $amount === null ? null : 'EUR', $amount === null ? null : 2, $state, str_repeat('a', 64));
    }

    private function month(array $rows, string $period = '2044-12'): array
    {
        return (new StrategyWorkflowService())->inspectMonth($this->definition(), 42, 'synthetic_strategy', 1, $period, $rows);
    }

    public function test_order_unknown_zero_and_actual_authority_are_separate(): void
    {
        $empty = $this->month([]);
        self::assertSame('unknown', $empty['checklist_status']);
        self::assertNull($empty['steps'][0]['suggested_minor']);
        $outOfOrder = $this->month([$this->row('second', amount: '9007199254740993')]);
        self::assertSame('inconsistent_order', $outOfOrder['checklist_status']);
        self::assertNull($outOfOrder['steps'][1]['suggested_minor']);
        self::assertSame('predecessor_held', $outOfOrder['steps'][1]['suggestion_status']);
        $full = $this->month([$this->row('second', amount: '9007199254740993'), $this->row()]);
        self::assertSame('declared_complete', $full['checklist_status']);
        self::assertSame(['first', 'second'], array_column($full['steps'], 'step_key'));
        self::assertSame(['0', '9007199254740993'], array_column($full['steps'], 'suggested_minor'));
        self::assertSame(2, $full['ordered_checked_count']);
        self::assertNull($full['actual_completion']);
        self::assertNull($full['steps'][1]['approved_minor']);
        self::assertNull($full['steps'][1]['recorded_minor']);
        self::assertNull($full['steps'][1]['externally_confirmed_minor']);
        self::assertFalse($full['action_authority']);
    }

    public function test_negative_surplus_and_reversed_predecessor_cannot_suggest_allocation(): void
    {
        $result = $this->month([$this->row(amount: '-7', state: 'reversed'),
            $this->row('second', amount: '9007199254740993', state: 'not_started')]);
        self::assertSame('-7', $result['steps'][0]['declared_amount_minor']);
        self::assertSame('negative_held', $result['steps'][0]['suggestion_status']);
        self::assertNull($result['steps'][0]['suggested_minor']);
        self::assertNull($result['steps'][1]['suggested_minor']);
        self::assertSame('declared_incomplete', $result['checklist_status']);
    }

    public function test_annual_projection_does_not_reuse_december_or_infer_missing_months(): void
    {
        $service = new StrategyWorkflowService();
        $rows = [$this->row(), $this->row('second', amount: '9007199254740993')];
        $year = $service->inspectYear($this->definition(), 42, 'synthetic_strategy', 1, 2044, $rows);
        self::assertCount(12, $year['months']);
        self::assertSame('2044-12', $year['months'][11]['period']);
        self::assertSame(1, $year['months_with_complete_declared_checklist']);
        self::assertSame(11, $year['months_with_unknown_checklist']);
        self::assertNull($year['annual_actual_completion']);
        self::assertSame('unknown', $this->month([], '2045-01')['checklist_status']);
        self::assertFalse($year['qualified']);
    }

    public function test_foreign_owner_version_period_duplicate_or_changed_custom_amount_rejects(): void
    {
        foreach ([[$this->row(owner: 43)], [$this->row(version: 2)],
            [$this->row(period: '2045-01')], [$this->row(digest: str_repeat('b', 64))],
            [$this->row(), $this->row()], [$this->row('second', amount: '1')],
            [$this->row('unknown_step')]] as $rows) {
            try {
                $this->month($rows);
                self::fail('Inconsistent step evidence accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('strategy', strtolower($exception->getMessage()));
            }
        }
    }
}
