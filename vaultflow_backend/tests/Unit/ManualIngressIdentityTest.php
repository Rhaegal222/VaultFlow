<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Services\Accounting\LedgerDelta;
use App\Services\Accounting\ManualIngressIdentity;
use PHPUnit\Framework\TestCase;

final class ManualIngressIdentityTest extends TestCase
{
    private function declaration(array $changes = []): ManualIngressDeclaration
    {
        return ManualIngressDeclaration::fromFields(array_replace([
            'version' => 1, 'operation_id' => 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            'kind' => 'deposit', 'asset_id' => 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb',
            'amount_minor' => '73', 'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2024-06-07',
            'counter_asset_id' => null, 'expected_current_minor' => null, 'confirmed' => true,
        ], $changes));
    }

    private function pair(ManualIngressDeclaration $d, int $delta, ?int $counter = null): array
    {
        // Independent expected identity encoding, not the validator's output.
        $key = 'manual.v1:'.hash('sha256', json_encode([1, 'manual_ingress_operation', 19, $d->operationId], JSON_THROW_ON_ERROR));
        $digest = hash('sha256', json_encode([1, 'manual_ingress_journal', 19, $d->operationId, $d->declarationDigest], JSON_THROW_ON_ERROR));
        $id = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
        return [
            (object) ['user_id' => '19', 'operation_id' => $d->operationId, 'declaration_digest' => $d->declarationDigest,
                'operation_key' => $key, 'journal_digest' => $digest, 'kind' => $d->kind->value,
                'posting_id' => $id, 'contract_version' => 1],
            (object) ['id' => $id, 'user_id' => 19, 'operation_key' => $key, 'payload_digest' => $digest,
                'kind' => $d->kind->value, 'asset_id' => $d->assetId, 'delta_minor' => (string) $delta,
                'counter_asset_id' => $d->counterAssetId, 'counter_delta_minor' => $counter,
                'currency' => $d->amount->currency, 'currency_scale' => '2', 'booked_on' => $d->bookedOn,
                'effective_on' => $d->bookedOn, 'counter_booked_on' => null, 'provenance' => 'manual_declared',
                'contract_version' => 1, 'reconciliation_id' => null, 'canonical_movement_id' => null,
                'source_kind' => null, 'salary_decision_id' => null, 'reversal_of' => null],
        ];
    }

    public function test_all_five_operations_compare_exact_historical_deltas_and_keys(): void
    {
        $check = new ManualIngressIdentity(new LedgerDelta);
        foreach ([
            [[], 73, null],
            [['kind' => 'opening', 'amount_minor' => '-11'], -11, null],
            [['kind' => 'withdrawal'], -73, null],
            [['kind' => 'set', 'amount_minor' => '-8', 'expected_current_minor' => '14'], -22, null],
            [['kind' => 'set', 'expected_current_minor' => '73'], 0, null],
            [['kind' => 'transfer', 'counter_asset_id' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc'], -73, 73],
        ] as [$changes, $delta, $counter]) {
            $d = $this->declaration($changes);
            [$r, $p] = $this->pair($d, $delta, $counter);
            self::assertSame(['operation_key' => $r->operation_key, 'journal_digest' => $r->journal_digest], $check->keys(19, $d));
            self::assertTrue($check->matches(19, $d, $r, $p));
            $p->delta_minor = (string) ($delta + 1);
            self::assertFalse($check->matches(19, $d, $r, $p));
        }
    }

    public function test_rejects_mismatched_or_missing_fields_even_with_valid_digests(): void
    {
        $check = new ManualIngressIdentity(new LedgerDelta);
        $d = $this->declaration(['kind' => 'transfer', 'counter_asset_id' => 'cccccccc-cccc-4ccc-8ccc-cccccccccccc']);
        [$r, $p] = $this->pair($d, -73, 73);
        self::assertTrue($check->matches(19, $d, $r, $p));
        foreach ([
            'id' => $d->operationId, 'user_id' => 20, 'operation_key' => 'other',
            'payload_digest' => str_repeat('a', 64), 'kind' => 'withdrawal', 'asset_id' => $d->counterAssetId,
            'delta_minor' => -73.0, 'counter_asset_id' => $d->assetId, 'counter_delta_minor' => '073',
            'currency' => 'USD', 'currency_scale' => true, 'booked_on' => '2024-06-08',
            'effective_on' => '2024-06-08', 'counter_booked_on' => '2024-06-07',
            'provenance' => 'p2_standalone', 'contract_version' => '01', 'reconciliation_id' => $d->operationId,
            'canonical_movement_id' => $d->operationId, 'source_kind' => 'other',
            'salary_decision_id' => $d->operationId, 'reversal_of' => $d->operationId,
        ] as $field => $value) {
            $changed = clone $p;
            $changed->{$field} = $value;
            self::assertFalse($check->matches(19, $d, $r, $changed), $field);
        }
        foreach (get_object_vars($r) as $field => $value) {
            $changed = clone $r;
            unset($changed->{$field});
            self::assertFalse($check->matches(19, $d, $changed, $p), $field);
        }
        foreach (get_object_vars($p) as $field => $value) {
            $changed = clone $p;
            unset($changed->{$field});
            self::assertFalse($check->matches(19, $d, $r, $changed), $field);
        }
        self::assertFalse($check->matches(20, $d, $r, $p));
        self::assertFalse($check->matches(0, $d, $r, $p));
        self::assertFalse($check->matches(19, $this->declaration(['amount_minor' => '74',
            'kind' => 'transfer', 'counter_asset_id' => $d->counterAssetId]), $r, $p));
    }

    public function test_set_overflow_is_denied_and_exact_large_integer_is_not_rounded(): void
    {
        $check = new ManualIngressIdentity(new LedgerDelta);
        $d = $this->declaration(['kind' => 'set', 'amount_minor' => (string) PHP_INT_MAX,
            'expected_current_minor' => '-1']);
        [$r, $p] = $this->pair($d, PHP_INT_MAX);
        self::assertFalse($check->matches(19, $d, $r, $p));
        $d = $this->declaration(['amount_minor' => (string) PHP_INT_MAX]);
        [$r, $p] = $this->pair($d, PHP_INT_MAX);
        self::assertTrue($check->matches(19, $d, $r, $p));
        $p->delta_minor = (string) (PHP_INT_MAX - 1);
        self::assertFalse($check->matches(19, $d, $r, $p));
    }
}
