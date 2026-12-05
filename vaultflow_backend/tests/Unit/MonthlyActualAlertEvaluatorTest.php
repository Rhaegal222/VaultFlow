<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Alerts\MonthlyActualAlertEvaluator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class MonthlyActualAlertEvaluatorTest extends TestCase
{
    private function rule(): array
    {
        return ['metric' => 'savings_minor', 'month' => '2024-02',
            'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
            'currency' => 'EUR', 'scale' => 2,
            'required_asset_ids' => ['00000000-0000-4000-8000-000000000001'],
            'threshold_minor' => '0', 'operator' => 'gte'];
    }

    private function evidence(): array
    {
        $rule = $this->rule();
        unset($rule['operator'], $rule['threshold_minor']);
        return $rule + ['contract' => 'scoped_monthly_actual_alert_evidence_v1',
            'status' => 'known', 'value_minor' => '0', 'blockers' => [],
            'scope_is_owner_wide' => false, 'posting_authority' => false, 'notification_authority' => false,
            'attestations' => [['asset_id' => $rule['required_asset_ids'][0], 'current_validity' => 'current',
                'attestation_id' => 'synthetic-attestation', 'attestation_digest' => str_repeat('a', 64)]]];
    }

    public function test_known_zero_is_comparable_but_unknown_stale_and_error_are_not(): void
    {
        $evaluator = new MonthlyActualAlertEvaluator();
        $rule = $this->rule();
        $evidence = $this->evidence();
        self::assertTrue($evaluator->evaluate($rule, $evidence)['matches']);
        foreach (['unknown', 'stale'] as $state) {
            $result = $evaluator->evaluate($rule, array_replace($evidence,
                ['status' => $state, 'value_minor' => null, 'blockers' => ['synthetic-unqualified']]));
            self::assertSame($state, $result['evidence_status']);
            self::assertNull($result['matches']);
            self::assertFalse($result['resolution_authority']);
        }
        self::assertSame('error', $evaluator->evaluate($rule, null)['evidence_status']);
        self::assertNull($evaluator->evaluate($rule, null)['matches']);
    }

    public function test_explicit_equality_direction_and_large_signed_integer_comparison(): void
    {
        $evaluator = new MonthlyActualAlertEvaluator();
        foreach (['lt' => false, 'lte' => true, 'eq' => true, 'gte' => true, 'gt' => false] as $operator => $expected) {
            self::assertSame($expected, $evaluator->evaluate(array_replace($this->rule(), ['operator' => $operator]), $this->evidence())['matches']);
        }
        $rule = array_replace($this->rule(), ['operator' => 'lt', 'threshold_minor' => '-922337203685477580812345']);
        $evidence = array_replace($this->evidence(), ['value_minor' => '-922337203685477580812346']);
        $result = $evaluator->evaluate($rule, $evidence);
        self::assertTrue($result['matches']);
        self::assertFalse($result['posting_authority']);
        self::assertFalse($result['notification_authority']);
        self::assertFalse($result['resolution_authority']);
    }

    public function test_incomparable_or_malformed_evidence_never_resolves_or_matches(): void
    {
        $evaluator = new MonthlyActualAlertEvaluator();
        $evidence = $this->evidence();
        foreach ([
            ['currency' => 'USD'], ['scale' => 3], ['metric' => 'income_minor'],
            ['period' => ['start' => '2024-02-01', 'end' => '2024-02-28']],
            ['required_asset_ids' => ['00000000-0000-4000-8000-000000000002']],
            ['notification_authority' => true], ['value_minor' => 0], ['value_minor' => '-0'],
            ['value_minor' => '01'], ['status' => 'unknown'], ['blockers' => ['synthetic-blocker']],
            ['attestations' => []],
        ] as $change) {
            $result = $evaluator->evaluate($this->rule(), array_replace($evidence, $change));
            self::assertSame('error', $result['evidence_status']);
            self::assertNull($result['matches']);
            self::assertFalse($result['resolution_authority']);
        }
    }

    public function test_rule_cannot_infer_operator_or_threshold(): void
    {
        $rule = $this->rule();
        unset($rule['operator']);
        $this->expectException(InvalidArgumentException::class);
        (new MonthlyActualAlertEvaluator())->evaluate($rule, $this->evidence());
    }
}
