<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OverflowException;

/**
 * Pure identity comparison for a supplied historical receipt/posting pair.
 * Not authentication, account ownership verification, historical balance proof,
 * current eligibility, duplicate economic event detection or posting authority.
 */
final class ManualIngressIdentity
{
    public function __construct(private readonly LedgerDelta $math) {}

    /** @return array{operation_key: string, journal_digest: string} */
    public function keys(int $ownerId, ManualIngressDeclaration $declaration): array
    {
        if ($ownerId <= 0) {
            throw new InvalidArgumentException('Positive owner identity required.');
        }

        return [
            'operation_key' => 'manual.v1:'.hash('sha256', json_encode(
                [1, 'manual_ingress_operation', $ownerId, $declaration->operationId], JSON_THROW_ON_ERROR)),
            'journal_digest' => hash('sha256', json_encode(
                [1, 'manual_ingress_journal', $ownerId, $declaration->operationId, $declaration->declarationDigest], JSON_THROW_ON_ERROR)),
        ];
    }

    /** Compare persisted scalar fields without loose PHP coercion or current-balance substitution. */
    public function matches(int $ownerId, ManualIngressDeclaration $declaration, object $receipt, object $posting): bool
    {
        if ($ownerId <= 0) {
            return false;
        }
        $r = get_object_vars($receipt);
        $p = get_object_vars($posting);
        $id = $p['id'] ?? null;
        if (! is_string($id) || ! Str::isUuid($id) || strtolower($id) !== $id) {
            return false;
        }
        $keys = $this->keys($ownerId, $declaration);
        $amount = $declaration->amount;
        try {
            $delta = match ($declaration->kind) {
                LedgerOperation::Opening => $amount,
                LedgerOperation::Deposit => $this->math->deposit($amount),
                LedgerOperation::Withdrawal, LedgerOperation::Transfer => $this->math->withdrawal($amount),
                LedgerOperation::Set => $this->math->set(
                    new MinorAmount($declaration->expectedCurrentMinor, $amount->currency, $amount->scale), $amount),
            };
            $counter = $declaration->kind === LedgerOperation::Transfer
                ? $this->math->deposit($amount)->minor : null;
        } catch (InvalidArgumentException|OverflowException) {
            return false;
        }

        return $this->fieldsMatch($r, [
            'user_id' => $ownerId, 'operation_id' => $declaration->operationId,
            'declaration_digest' => $declaration->declarationDigest,
            'operation_key' => $keys['operation_key'], 'journal_digest' => $keys['journal_digest'],
            'kind' => $declaration->kind->value, 'posting_id' => $id, 'contract_version' => 1,
        ]) && $this->fieldsMatch($p, [
            'user_id' => $ownerId, 'operation_key' => $keys['operation_key'],
            'payload_digest' => $keys['journal_digest'], 'kind' => $declaration->kind->value,
            'asset_id' => $declaration->assetId, 'delta_minor' => $delta->minor,
            'counter_asset_id' => $declaration->counterAssetId, 'counter_delta_minor' => $counter,
            'currency' => $amount->currency, 'currency_scale' => $amount->scale,
            'booked_on' => $declaration->bookedOn, 'effective_on' => $declaration->bookedOn,
            'counter_booked_on' => null, 'provenance' => 'manual_declared', 'contract_version' => 1,
            'reconciliation_id' => null, 'canonical_movement_id' => null,
            'source_kind' => null, 'salary_decision_id' => null, 'reversal_of' => null,
        ]);
    }

    private function fieldsMatch(array $actual, array $expected): bool
    {
        foreach ($expected as $key => $value) {
            if (! array_key_exists($key, $actual)) {
                return false;
            }
            $field = $actual[$key];
            // PostgreSQL/PDO may return an integer as canonical decimal text.
            // No floats, booleans, leading zeros, exponent or lossy casts.
            if (is_int($value)) {
                if ((! is_int($field) && ! is_string($field)) || (string) $field !== (string) $value) {
                    return false;
                }
            } elseif ($field !== $value) {
                return false;
            }
        }

        return true;
    }
}
