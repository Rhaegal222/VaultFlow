<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\EvidenceReference;
use App\Data\Reconciliation\ExpectedSalaryObligation;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\SalaryReceiptCandidate;
use App\Data\Reconciliation\SalaryReconciliationInput;
use App\Services\Reconciliation\SalaryReconciliationService;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SalaryReconciliationServiceTest extends TestCase
{
    private function obligation(string $id = 'a', ?int $payroll = 12300, string $coverage = 'unknown', ?string $due = '2045-02-15'): SalaryReconciliationInput
    {
        return new SalaryReconciliationInput($id,
            new ExpectedSalaryObligation(1, 'employment-'.$id, 'employer-'.$id, '2045-01', 'regular',
                new MinorAmount(12700, 'EUR', 2), $due,
                new EvidenceReference(1, 'synthetic-source', 'revision-'.$id, new DateTimeImmutable('2045-01-01'), new DateTimeImmutable('2045-04-01'))),
            $payroll === null ? null : new MinorAmount($payroll, 'EUR', 2), $coverage);
    }

    private function receipt(string $id, int $minor, array $eligible = ['a'], ?string $explicit = null, string $date = '2045-06-01', int $owner = 1): SalaryReceiptCandidate
    {
        return new SalaryReceiptCandidate($owner, $id, new MinorAmount($minor, 'EUR', 2), $date, $eligible, $explicit);
    }

    public function test_late_unique_exact_split_and_expected_difference_are_independent(): void
    {
        $result = (new SalaryReconciliationService())->evaluate(1, '2045-06-30', [$this->obligation()], [
            $this->receipt('x', 4100), $this->receipt('y', 8200),
        ])['a'];
        self::assertSame('matched', $result['matching_status']);
        self::assertSame(['x' => 4100, 'y' => 8200], $result['allocations_minor']);
        self::assertSame(0, $result['residual_minor']);
        self::assertSame(-400, $result['payroll_expected_difference_minor']);
        self::assertSame('unknown', $result['coverage_status']);
        self::assertFalse($result['overdue']);
    }

    public function test_competing_subsets_and_cross_obligation_credit_remain_ambiguous(): void
    {
        $service = new SalaryReconciliationService();
        $result = $service->evaluate(1, '2045-06-30', [$this->obligation()], [
            $this->receipt('x', 4100), $this->receipt('y', 8200), $this->receipt('z', 12300),
        ])['a'];
        self::assertSame('ambiguous', $result['matching_status']);
        self::assertSame([], $result['allocations_minor']);
        $both = $service->evaluate(1, '2045-06-30', [$this->obligation(), $this->obligation('b')], [
            $this->receipt('x', 12300, ['a', 'b']),
        ]);
        self::assertSame('ambiguous', $both['a']['matching_status']);
        self::assertSame('ambiguous', $both['b']['matching_status']);
        self::assertSame([], $both['b']['allocations_minor']);
        $explicit = $service->evaluate(1, '2045-06-30', [$this->obligation(), $this->obligation('b')], [
            $this->receipt('x', 12300, ['a', 'b'], 'a'),
        ]);
        self::assertSame('matched', $explicit['a']['matching_status']);
        self::assertSame('unmatched', $explicit['b']['matching_status']);
    }

    public function test_only_explicit_partial_is_allocated_and_overdue_requires_coverage(): void
    {
        $service = new SalaryReconciliationService();
        $result = $service->evaluate(1, '2045-06-30', [$this->obligation()], [$this->receipt('x', 4100, explicit: 'a')])['a'];
        self::assertSame('partial', $result['matching_status']);
        self::assertSame(8200, $result['residual_minor']);
        self::assertFalse($result['overdue']);
        $covered = $service->evaluate(1, '2045-06-30', [$this->obligation(coverage: 'complete')], [$this->receipt('x', 4100, explicit: 'a')])['a'];
        self::assertTrue($covered['overdue']);
        $unlinked = $service->evaluate(1, '2045-06-30', [$this->obligation()], [$this->receipt('x', 12299)])['a'];
        self::assertSame('requires_review', $unlinked['matching_status']);
        self::assertSame([], $unlinked['allocations_minor']);
    }

    public function test_missing_payroll_does_not_erase_receipt_or_invent_due_or_residual(): void
    {
        $result = (new SalaryReconciliationService())->evaluate(1, '2045-06-30', [$this->obligation(payroll: null, due: null)], [
            $this->receipt('x', 4100, explicit: 'a'),
        ])['a'];
        self::assertSame('linked_receipt', $result['matching_status']);
        self::assertFalse($result['payroll_available']);
        self::assertSame(4100, $result['allocated_minor']);
        self::assertSame('unknown', $result['due_status']);
        self::assertNull($result['residual_minor']);
        self::assertFalse($result['overdue']);
    }

    public function test_overallocation_is_mismatch_and_future_credit_not_used(): void
    {
        $service = new SalaryReconciliationService();
        $result = $service->evaluate(1, '2045-06-30', [$this->obligation()], [
            $this->receipt('x', 12301, explicit: 'a'), $this->receipt('future', 12300, date: '2045-07-01'),
        ])['a'];
        self::assertSame('mismatch', $result['matching_status']);
        self::assertSame([], $result['allocations_minor']);
    }

    public function test_duplicate_receipts_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SalaryReconciliationService())->evaluate(1, '2045-06-30', [$this->obligation()], [
            $this->receipt('x', 12300), $this->receipt('x', 12300),
        ]);
    }

    public function test_foreign_receipt_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new SalaryReconciliationService())->evaluate(1, '2045-06-30', [$this->obligation()], [$this->receipt('x', 12300, owner: 2)]);
    }

    public function test_receipt_eligibility_rejects_malformed_scope_without_coercion(): void
    {
        $limit = array_map(fn (int $i): string => 'obligation-'.$i, range(1, 100));
        $valid = $this->receipt('valid', 7, $limit, 'obligation-100');
        self::assertSame($limit, $valid->eligibleObligationIds);
        self::assertSame('obligation-100', $valid->explicitObligationId);
        self::assertSame([], $this->receipt('unrelated', 7, [])->eligibleObligationIds);

        foreach ([
            [['a', ['nested']], null],
            [['a', new \\stdClass()], null],
            [['a', null], null],
            [['a', 1], null],
            [['a', true], null],
            [['a', ''], null],
            [['a', ' '], null],
            [['a', 'a'], null],
            [['key' => 'a'], null],
            [[...$limit, 'obligation-101'], null],
            [['a'], 'b'],
            [[], 'a'],
        ] as [$eligible, $explicit]) {
            // Escalate PHP warnings to prove rejection is typed, not coercion.
            set_error_handler(static function (int $severity, string $message): never {
                throw new \\ErrorException($message, 0, $severity);
            });
            try {
                $this->receipt('invalid', 7, $eligible, $explicit);
                self::fail('Malformed receipt eligibility accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertNotSame('', $error->getMessage());
            } finally {
                restore_error_handler();
            }
        }
        // Numeric-looking identifiers are strings, not interchangeable evidence.
        self::assertSame(['1', '01'], $this->receipt('distinct', 7, ['1', '01'])->eligibleObligationIds);
    }

    public function test_salary_proposal_rejects_incomplete_eligibility_scope_before_matching(): void
    {
        $service = new SalaryReconciliationService();
        foreach ([
            $this->receipt('current', 7, ['a', 'missing']),
            $this->receipt('future', 7, ['a', 'missing'], date: '2045-07-01'),
            $this->receipt('linked', 7, ['a', 'missing'], 'a'),
        ] as $receipt) {
            try {
                $service->evaluate(1, '2045-06-30', [$this->obligation(payroll: 7)], [$receipt]);
                self::fail('Incomplete obligation scope accepted.');
            } catch (InvalidArgumentException $error) {
                self::assertSame('Incomplete obligation scope.', $error->getMessage());
            }
        }
        $complete = $service->evaluate(1, '2045-06-30',
            [$this->obligation(payroll: 7), $this->obligation('b', payroll: 7)],
            [$this->receipt('shared', 7, ['a', 'b'])]);
        self::assertSame('ambiguous', $complete['a']['matching_status']);
        self::assertSame('ambiguous', $complete['b']['matching_status']);
        self::assertSame([], $complete['a']['allocations_minor']);
        self::assertSame([], $complete['b']['allocations_minor']);
    }

    public function test_bounded_subset_proposals_match_independent_mask_oracle(): void
    {
        $service = new SalaryReconciliationService();
        // Four distinct evidence identities; equal amounts are not interchangeable.
        for ($encoded = 0; $encoded < 81; $encoded++) {
            $digits = $encoded;
            $amounts = [];
            $receipts = [];
            for ($i = 0; $i < 4; $i++) {
                $amount = 1 + $digits % 3;
                $digits = intdiv($digits, 3);
                $id = 'receipt-'.$i;
                $amounts[$id] = $amount;
                $receipts[] = $this->receipt($id, $amount);
            }
            $ids = array_keys($amounts);
            for ($target = 1; $target <= 12; $target++) {
                $solutions = [];
                for ($mask = 1; $mask < 16; $mask++) {
                    $subset = [];
                    for ($i = 0; $i < 4; $i++) {
                        if (($mask & (1 << $i)) !== 0) {
                            $subset[$ids[$i]] = $amounts[$ids[$i]];
                        }
                    }
                    if (array_sum($subset) === $target) {
                        $solutions[] = $subset;
                    }
                }
                $expected = count($solutions) === 1 ? $solutions[0] : [];
                $status = match (count($solutions)) {
                    0 => 'requires_review',
                    1 => 'matched',
                    default => 'ambiguous',
                };
                $input = [$this->obligation(payroll: $target)];
                $result = $service->evaluate(1, '2045-06-30', $input, $receipts)['a'];
                self::assertSame($status, $result['matching_status']);
                self::assertSame($expected, $result['allocations_minor']);
                self::assertSame(array_sum($expected), $result['allocated_minor']);
                self::assertSame($target - array_sum($expected), $result['residual_minor']);
                self::assertFalse($result['overdue']);
                self::assertSame($result, $service->evaluate(1, '2045-06-30', $input, array_reverse($receipts))['a']);
            }
        }
    }

    public function test_candidate_bound_counts_only_current_eligible_receipts_and_never_guesses(): void
    {
        $service = new SalaryReconciliationService();
        $receipts = [];
        $expected = [];
        for ($i = 0; $i < 16; $i++) {
            $id = sprintf('receipt-%02d', $i);
            $receipts[] = $this->receipt($id, 1);
            $expected[$id] = 1;
        }
        $input = [$this->obligation(payroll: 16)];
        $asOf = '2045-06-30';
        $atLimit = $service->evaluate(1, $asOf, $input, $receipts)['a'];
        self::assertSame('matched', $atLimit['matching_status']);
        self::assertSame($expected, $atLimit['allocations_minor']);
        self::assertSame(0, $atLimit['residual_minor']);

        $future = $this->receipt('future', 1, date: '2045-07-01');
        self::assertSame($atLimit, $service->evaluate(1, $asOf, $input, [...$receipts, $future])['a']);
        $unrelated = $this->receipt('unrelated', 1, eligible: []);
        self::assertSame($atLimit, $service->evaluate(1, $asOf, $input, [...$receipts, $unrelated])['a']);
        $incompatible = new SalaryReceiptCandidate(1, 'foreign-currency', new MinorAmount(1, 'USD', 2), $asOf, ['a']);
        self::assertSame($atLimit, $service->evaluate(1, $asOf, $input, [...$receipts, $incompatible])['a']);

        // Even when the extra credit cannot participate in any exact subset,
        // exceeding the bounded search scope must not produce an automatic proposal.
        $overLimit = $service->evaluate(1, $asOf, $input, [...$receipts, $this->receipt('extra', 17)])['a'];
        self::assertSame('ambiguous', $overLimit['matching_status']);
        self::assertSame([], $overLimit['allocations_minor']);
        self::assertSame(16, $overLimit['residual_minor']);
        self::assertFalse($overLimit['overdue']);
    }

    public function test_explicit_receipt_is_preserved_when_residual_matching_is_unique_or_ambiguous(): void
    {
        $service = new SalaryReconciliationService();
        $input = [$this->obligation(payroll: 19)];
        $linked = $this->receipt('linked', 7, explicit: 'a');
        $left = $this->receipt('left', 5);
        $right = $this->receipt('right', 7);
        $direct = $this->receipt('direct', 12);
        foreach ([
            [[$linked, $left, $right], 'matched', ['left' => 5, 'linked' => 7, 'right' => 7], 0],
            [[$linked, $left, $right, $direct], 'ambiguous', ['linked' => 7], 12],
            [[$linked, $left], 'partial', ['linked' => 7], 12],
            [[$linked, $this->receipt('extra-linked', 13, explicit: 'a'), $direct], 'mismatch', [], 19],
            [[$linked, $this->receipt('exact-linked', 12, explicit: 'a'), $direct], 'matched', ['exact-linked' => 12, 'linked' => 7], 0],
        ] as [$receipts, $status, $allocations, $residual]) {
            $result = $service->evaluate(1, '2045-06-30', $input, $receipts)['a'];
            self::assertSame($status, $result['matching_status']);
            self::assertSame($allocations, $result['allocations_minor']);
            self::assertSame(array_sum($allocations), $result['allocated_minor']);
            self::assertSame($residual, $result['residual_minor']);
            self::assertSame('unknown', $result['coverage_status']);
            self::assertFalse($result['overdue']);
            self::assertSame($result, $service->evaluate(1, '2045-06-30', $input, array_reverse($receipts))['a']);
        }
    }

    public function test_currency_and_scale_are_both_required_for_residual_matching(): void
    {
        $service = new SalaryReconciliationService();
        $asOf = '2045-06-30';
        $inputs = [$this->obligation(payroll: 19), $this->obligation('b', payroll: 12)];
        $linked = $this->receipt('linked', 7, explicit: 'a');
        $good = $this->receipt('good', 12);
        foreach ([new MinorAmount(12, 'USD', 2), new MinorAmount(12, 'EUR', 3)] as $amount) {
            $wrong = new SalaryReceiptCandidate(1, 'wrong', $amount, $asOf, ['a', 'b']);
            $matched = $service->evaluate(1, $asOf, $inputs, [$linked, $good, $wrong]);
            self::assertSame('matched', $matched['a']['matching_status']);
            self::assertSame(['good' => 12, 'linked' => 7], $matched['a']['allocations_minor']);
            self::assertSame(0, $matched['a']['residual_minor']);
            self::assertSame('unmatched', $matched['b']['matching_status']);
            self::assertSame([], $matched['b']['allocations_minor']);
            $noMatch = $service->evaluate(1, $asOf, $inputs, [$linked, $wrong])['a'];
            self::assertSame('partial', $noMatch['matching_status']);
            self::assertSame(12, $noMatch['residual_minor']);

            $wrongExplicit = new SalaryReceiptCandidate(1, 'wrong', $amount, $asOf, ['a'], 'a');
            $conflict = $service->evaluate(1, $asOf, $inputs, [$linked, $good, $wrongExplicit])['a'];
            self::assertSame('mismatch', $conflict['matching_status']);
            self::assertSame([], $conflict['allocations_minor']);
            self::assertSame(19, $conflict['residual_minor']);
            self::assertFalse($conflict['overdue']);
            self::assertSame($conflict, $service->evaluate(1, $asOf, $inputs, [$wrongExplicit, $good, $linked])['a']);
        }
        $contested = $this->receipt('contested', 12, ['a', 'b']);
        $ambiguous = $service->evaluate(1, $asOf, $inputs, [$linked, $good, $contested]);
        self::assertSame('ambiguous', $ambiguous['a']['matching_status']);
        self::assertSame(['linked' => 7], $ambiguous['a']['allocations_minor']);
        self::assertSame(12, $ambiguous['a']['residual_minor']);
        self::assertSame('ambiguous', $ambiguous['b']['matching_status']);
        self::assertSame([], $ambiguous['b']['allocations_minor']);
    }

    public function test_missing_payroll_never_combines_explicit_receipts_of_different_denominations(): void
    {
        $service = new SalaryReconciliationService();
        $asOf = '2045-06-30';
        $input = [$this->obligation(payroll: null, coverage: 'complete')];
        $first = new SalaryReceiptCandidate(1, 'first', new MinorAmount(11, 'USD', 3), $asOf, ['a'], 'a');
        $second = new SalaryReceiptCandidate(1, 'second', new MinorAmount(17, 'USD', 3), $asOf, ['a'], 'a');
        $unlinked = new SalaryReceiptCandidate(1, 'unlinked', new MinorAmount(23, 'USD', 3), $asOf, ['a']);
        $result = $service->evaluate(1, $asOf, $input, [$first, $second, $unlinked])['a'];
        self::assertSame('linked_receipt', $result['matching_status']);
        self::assertSame(['first' => 11, 'second' => 17], $result['allocations_minor']);
        self::assertSame(28, $result['allocated_minor']);
        self::assertSame('USD', $result['allocation_currency']);
        self::assertSame(3, $result['allocation_scale']);
        self::assertNull($result['residual_minor']);
        self::assertNull($result['payroll_expected_difference_minor']);
        self::assertFalse($result['payroll_available']);
        self::assertFalse($result['overdue']);
        self::assertSame($result, $service->evaluate(1, $asOf, $input, [$unlinked, $second, $first])['a']);

        foreach ([new MinorAmount(17, 'EUR', 3), new MinorAmount(17, 'USD', 2)] as $amount) {
            $incompatible = new SalaryReceiptCandidate(1, 'second', $amount, $asOf, ['a'], 'a');
            $conflict = $service->evaluate(1, $asOf, $input, [$first, $incompatible])['a'];
            self::assertSame('mismatch', $conflict['matching_status']);
            self::assertSame([], $conflict['allocations_minor']);
            self::assertSame(0, $conflict['allocated_minor']);
            self::assertNull($conflict['allocation_currency']);
            self::assertNull($conflict['allocation_scale']);
            self::assertNull($conflict['residual_minor']);
            self::assertFalse($conflict['overdue']);
            self::assertSame($conflict, $service->evaluate(1, $asOf, $input, [$incompatible, $first])['a']);
        }
    }
}
