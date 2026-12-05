<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Contributions\DeclaredAllocationPreview;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DeclaredAllocationPreviewTest extends TestCase
{
    private function scope(string $basis = 'market_value'): array
    {
        return ['owner_id' => 101, 'plan_id' => 'PlanX', 'version' => 2,
            'as_of' => '2048-02-29', 'currency' => 'ZZZ', 'scale' => 2, 'basis' => $basis];
    }

    private function row(string $id, ?string $amount, string $basis = 'market_value'): array
    {
        return ['instrument_id' => $id, 'basis' => $basis, 'amount_minor' => $amount];
    }

    public function test_complete_declared_allocations_preserve_exact_shares_and_basis(): void
    {
        $service = new DeclaredAllocationPreview();
        foreach (['market_value', 'invested_cost'] as $basis) {
            $scope = $this->scope($basis);
            $result = $service->inspect($scope, ['scope' => $scope, 'complete' => true,
                'rows' => [$this->row('B', '2', $basis), $this->row('A', '1', $basis), $this->row('C', '0', $basis)]]);
            self::assertSame('declared_complete', $result['status']);
            self::assertSame($basis, $result['basis']);
            self::assertSame('3', $result['declared_total_minor']);
            self::assertSame(['A', 'B', 'C'], array_column($result['rows'], 'instrument_id'));
            self::assertSame(['numerator' => '1', 'denominator' => '3'], $result['rows'][0]['declared_share']);
            self::assertSame(['numerator' => '0', 'denominator' => '3'], $result['rows'][2]['declared_share']);
            self::assertNull($result['actual_total_minor']);
            foreach (['coverage_verified', 'owned_resources_verified', 'qualified', 'action_authority'] as $key) {
                self::assertFalse($result[$key]);
            }
        }
    }

    public function test_incomplete_unknown_and_declared_zero_remain_distinct(): void
    {
        $scope = $this->scope();
        $service = new DeclaredAllocationPreview();
        foreach ([
            [true, [], 'declared_zero', '0'],
            [true, [$this->row('A', '0')], 'declared_zero', '0'],
            [false, [], 'unknown', null],
            [null, [$this->row('A', '0')], 'unknown', null],
            [true, [$this->row('A', '4'), $this->row('B', null)], 'unknown', null],
            [false, [$this->row('A', '4')], 'unknown', null],
        ] as [$complete, $rows, $status, $total]) {
            $result = $service->inspect($scope, ['scope' => $scope, 'complete' => $complete, 'rows' => $rows]);
            self::assertSame($status, $result['status']);
            self::assertSame($total, $result['declared_total_minor']);
            self::assertNull($result['actual_total_minor']);
            foreach ($result['rows'] as $row) {
                self::assertNull($row['declared_share']);
            }
        }
    }

    public function test_maximum_bounded_sum_is_exact(): void
    {
        $scope = $this->scope();
        $rows = [];
        for ($i = 0; $i < 128; $i++) {
            $rows[] = $this->row('I'.$i, '9999999999999999');
        }
        $result = (new DeclaredAllocationPreview())->inspect($scope, ['scope' => $scope, 'complete' => true, 'rows' => $rows]);
        self::assertSame('1279999999999999872', $result['declared_total_minor']);
        self::assertSame(128, $result['known_row_count']);
    }

    public function test_scope_mismatch_mixed_basis_duplicate_and_malformed_rows_fail_closed(): void
    {
        $scope = $this->scope();
        $valid = ['scope' => $scope, 'complete' => true, 'rows' => [$this->row('A', '2')]];
        $invalid = [];
        foreach (['owner_id' => 102, 'plan_id' => 'PlanY', 'version' => 3, 'as_of' => '2048-02-28',
            'currency' => 'YYY', 'scale' => 3, 'basis' => 'invested_cost'] as $key => $value) {
            $copy = $valid;
            $copy['scope'][$key] = $value;
            $invalid[] = $copy;
        }
        foreach ([
            [$this->row('A', '1'), $this->row('A', '2')],
            [$this->row('A', '1', 'invested_cost')],
            [$this->row('A', '01')], [$this->row('A', '-1')],
            [$this->row('A', '10000000000000000')],
            [$this->row('A', "1\n")], [$this->row('A', '1.2')],
            array_fill(0, 129, $this->row('A', '1')),
            ['not_a_list' => $this->row('A', '1')],
            [['instrument_id' => 'A', 'basis' => 'market_value', 'amount_minor' => 1]],
        ] as $rows) {
            $copy = $valid;
            $copy['rows'] = $rows;
            $invalid[] = $copy;
        }
        $copy = $valid;
        $copy['complete'] = 'true';
        $invalid[] = $copy;
        foreach ($invalid as $declaration) {
            try {
                (new DeclaredAllocationPreview())->inspect($scope, $declaration);
                self::fail('Malformed allocation accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertContains($exception->getMessage(), [
                    'Invalid declared allocation scope.', 'Invalid declared allocation row.',
                ]);
            }
        }
    }
}
