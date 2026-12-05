<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\ExactMoney;
use App\Services\Reconciliation\SalarySplitCapacity;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SalarySplitCapacityTest extends TestCase
{
    private const A = 'abcdef12-0000-4000-8000-000000000001';
    private const B = 'abcdef12-0000-4000-8000-000000000002';

    private function entry(string $id, mixed $residual, mixed $amount): array
    {
        return ['obligation_id' => $id, 'residual_minor' => $residual, 'amount_minor' => $amount];
    }

    public function test_explicit_split_preserves_both_residuals_and_is_order_independent(): void
    {
        $service = new SalarySplitCapacity();
        $entries = [$this->entry(self::B, 2900, 1300), $this->entry(strtoupper(self::A), 4100, 2700)];
        $result = $service->evaluate(6100, 700, $entries);
        self::assertSame([
            'allocated_minor' => 4000,
            'remaining_credit_minor' => 1400,
            'allocations' => [
                ['obligation_id' => self::A, 'amount_minor' => 2700, 'remaining_obligation_minor' => 1400],
                ['obligation_id' => self::B, 'amount_minor' => 1300, 'remaining_obligation_minor' => 1600],
            ],
        ], $result);
        self::assertSame($result, $service->evaluate(6100, 700, array_reverse($entries)));
        $next = $service->evaluate(6100, 4700, [$this->entry(self::A, 1400, 1400)]);
        self::assertSame(0, $next['remaining_credit_minor']);
        self::assertSame(0, $next['allocations'][0]['remaining_obligation_minor']);
        self::assertSame(1400, $next['allocated_minor']);
    }

    public function test_exact_upper_bound_without_rounding_or_overflow(): void
    {
        $max = ExactMoney::MAX_MINOR;
        $result = (new SalarySplitCapacity())->evaluate($max, 0, [
            $this->entry(self::A, $max, $max - 1),
            $this->entry(self::B, 1, 1),
        ]);
        self::assertSame($max, $result['allocated_minor']);
        self::assertSame(0, $result['remaining_credit_minor']);
        self::assertSame(1, $result['allocations'][0]['remaining_obligation_minor']);
    }

    public function test_unknown_invalid_and_over_capacity_inputs_fail_closed(): void
    {
        $valid = $this->entry(self::A, 500, 300);
        $service = new SalarySplitCapacity();
        foreach ([
            [null, 0, [$valid]],
            [0, 0, [$valid]],
            ['1000', 0, [$valid]],
            [1000.0, 0, [$valid]],
            [true, 0, [$valid]],
            [ExactMoney::MAX_MINOR + 1, 0, [$valid]],
            [1000, null, [$valid]],
            [1000, -1, [$valid]],
            [1000, 1001, [$valid]],
            [1000, 0, []],
            [1000, 0, ['entry' => $valid]],
            [1000, 0, array_fill(0, 101, $valid)],
            [1000, 0, [null]],
            [1000, 0, [$valid + ['extra' => true]]],
            [1000, 0, [$this->entry('invalid', 500, 300)]],
            [1000, 0, [$this->entry(self::A, null, 300)]],
            [1000, 0, [$this->entry(self::A, 0, 1)]],
            [1000, 0, [$this->entry(self::A, 500, 0)]],
            [1000, 0, [$this->entry(self::A, 500, -1)]],
            [1000, 0, [$this->entry(self::A, 500, '300')]],
            [1000, 0, [$this->entry(self::A, 500, 501)]],
            [1000, 701, [$valid]],
            [1000, 0, [$valid, $this->entry(self::B, 800, 701)]],
            [1000, 0, [$valid, $this->entry(strtoupper(self::A), 500, 100)]],
        ] as [$credit, $used, $entries]) {
            try {
                $service->evaluate($credit, $used, $entries);
                self::fail('Invalid allocation accepted.');
            } catch (ValidationException $error) {
                self::assertSame(['salary' => ['A bounded explicit allocation within known receipt and obligation capacity is required.']], $error->errors());
            }
        }
        self::assertSame(700, $service->evaluate(1000, 0, [$valid])['remaining_credit_minor']);
    }
}
