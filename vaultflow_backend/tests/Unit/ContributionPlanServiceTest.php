<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Contributions\ContributionPlanService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ContributionPlanServiceTest extends TestCase
{
    private function scope(): array
    {
        return [42, 'synthetic_plan', 3, '2044-02', 'EUR', 2];
    }

    private function slots(): array
    {
        return [
            ['slot_id' => 'later', 'due_on' => '2044-02-29', 'planned_minor' => '9007199254740993'],
            ['slot_id' => 'earlier', 'due_on' => '2044-02-02', 'planned_minor' => '17'],
        ];
    }

    private function row(string $slot = 'earlier', ?string $recorded = '0', ?string $confirmed = '0', array $overrides = []): array
    {
        return array_replace(['scope' => $this->scope(), 'schedule_digest' => hash('sha256', json_encode([$this->scope(), array_reverse($this->slots())], JSON_THROW_ON_ERROR)),
            'slot_id' => $slot, 'as_of' => '2044-02-15',
            'recorded_minor' => $recorded, 'confirmed_minor' => $confirmed, 'evidence_digest' => hash('sha256', $slot)], $overrides);
    }

    private function budget(array $overrides = []): array
    {
        return array_replace(['scope' => $this->scope(), 'as_of' => '2044-02-15', 'cap_minor' => '91',
            'committed_extra_minor' => '20', 'liquid_minor' => '100', 'protected_reserve_minor' => '30',
            'other_reserved_minor' => '15'], $overrides);
    }

    private function inspect(array $rows = [], ?array $slots = null, ?array $budget = null): array
    {
        return (new ContributionPlanService())->inspect(42, 'synthetic_plan', 3, '2044-02', '2044-02-15',
            'EUR', 2, $slots ?? $this->slots(), $rows, $budget ?? $this->budget());
    }

    public function test_schedule_is_ordered_and_unknown_is_not_overdue_or_zero(): void
    {
        $unknown = $this->inspect();
        self::assertSame(['earlier', 'later'], array_column($unknown['occurrences'], 'slot_id'));
        self::assertSame('past_due_date', $unknown['occurrences'][0]['calendar_status']);
        self::assertSame('unknown', $unknown['occurrences'][0]['confirmation_status']);
        self::assertNull($unknown['declared_confirmed_minor']);
        self::assertSame('2044-02-29', $unknown['next_due_candidate']);
        $partial = $this->inspect([$this->row()]);
        self::assertSame('declared_overdue', $partial['occurrences'][0]['confirmation_status']);
        self::assertSame('0', $partial['occurrences'][0]['declared_confirmed_minor']);
        self::assertNull($partial['declared_confirmed_minor']);
        self::assertSame('9007199254741010', $partial['planned_minor']);
        self::assertSame($unknown['schedule_digest'], $this->inspect(slots: array_reverse($this->slots()))['schedule_digest']);
        $reorderedFields = array_map(static fn (array $slot): array => array_reverse($slot, true), $this->slots());
        self::assertSame($unknown['schedule_digest'], $this->inspect(slots: $reorderedFields)['schedule_digest']);
    }

    public function test_recorded_and_confirmed_totals_remain_separate_and_unqualified(): void
    {
        $result = $this->inspect([$this->row(recorded: '17', confirmed: '7'), $this->row('later', '9007199254740993', '0')]);
        self::assertSame('9007199254741010', $result['declared_recorded_minor']);
        self::assertSame('7', $result['declared_confirmed_minor']);
        self::assertSame('declared_overdue', $result['occurrences'][0]['confirmation_status']);
        self::assertNull($result['actual_total_minor']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['action_authority']);
        self::assertNull($this->inspect(slots: [])['declared_confirmed_minor']);
    }

    public function test_budget_reserve_and_missing_inputs_never_authorize_an_extra(): void
    {
        $base = $this->inspect()['budget'];
        self::assertSame('71', $base['declared_remaining_minor']);
        self::assertSame('55', $base['declared_unreserved_minor']);
        self::assertSame('55', $base['diagnostic_ceiling_minor']);
        self::assertNull($base['proposed_extra_minor']);
        $breach = $this->inspect(budget: $this->budget(['liquid_minor' => '10', 'committed_extra_minor' => '95']))['budget'];
        self::assertSame('-4', $breach['declared_remaining_minor']);
        self::assertSame('-35', $breach['declared_unreserved_minor']);
        self::assertSame('0', $breach['diagnostic_ceiling_minor']);
        self::assertSame('breached', $breach['reserve_status']);
        self::assertSame('exceeded', $breach['budget_status']);
        $unknown = $this->inspect(budget: $this->budget(['other_reserved_minor' => null]))['budget'];
        self::assertNull($unknown['diagnostic_ceiling_minor']);
        self::assertNull($unknown['proposed_extra_minor']);
    }

    public function test_invalid_scope_duplicates_dates_and_amounts_fail_closed(): void
    {
        $cases = [
            [[$this->row(), $this->row()], null, null],
            [[$this->row(overrides: ['scope' => [43, 'synthetic_plan', 3, '2044-02', 'EUR', 2]])], null, null],
            [[$this->row(overrides: ['as_of' => '2044-02-16'])], null, null],
            [[$this->row(overrides: ['schedule_digest' => str_repeat('b', 64)])], null, null],
            [[$this->row()], [array_replace($this->slots()[0], ['planned_minor' => '8']), $this->slots()[1]], null],
            [[$this->row(), $this->row('later', overrides: ['evidence_digest' => hash('sha256', 'earlier')])], null, null],
            [[], [$this->slots()[0], $this->slots()[0]], null],
            [[], [array_replace($this->slots()[0], ['due_on' => '2044-02-30'])], null],
            [[], [array_replace($this->slots()[0], ['planned_minor' => '1.2'])], null],
            [[], null, $this->budget(['committed_extra_minor' => -1])],
        ];
        foreach ($cases as [$rows, $slots, $budget]) {
            try {
                $this->inspect($rows, $slots, $budget);
                self::fail('Invalid contribution input accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('contribution', $exception->getMessage());
            }
        }
    }
}
