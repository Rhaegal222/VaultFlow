<?php

declare(strict_types=1);

namespace App\Services\Transactions;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Reconciliation\TransferWindowRegistry;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Historical legacy flags are not canonical transfer or ledger authority. */
final class LegacyTransferReview
{
    private const MAX_INBOUND = 100;

    public function inspect(User $owner, string $movement): array
    {
        return DB::transaction(function () use ($owner, $movement): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $snapshot = $this->snapshot($owner, $movement);
            $snapshot['quarantined'] = DB::table('legacy_transfer_quarantine')->where('user_id', $owner->getKey())
                ->where('movement_id', $snapshot['movement']['id'])->exists();
            return $snapshot;
        }, 3);
    }

    public function request(User $owner, string $movement, string $operation, string $reason): array
    {
        $reason = trim($reason);
        if (! Str::isUuid($operation) || $reason === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $operation = strtolower($operation);
        $digest = hash('sha256', json_encode([strtolower($movement), $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $movement, $operation, $reason, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $existing = DB::table('legacy_transfer_review_requests')->where('user_id', $owner->getKey())
                ->where('operation_id', $operation)->first();
            if ($existing !== null) {
                $receipt = json_decode(Crypt::decryptString($existing->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
                if (! hash_equals($receipt['digest'], $digest)) {
                    $this->fail();
                }
                return $this->receipt($operation, $receipt['snapshot'], true);
            }
            $snapshot = $this->snapshot($owner, $movement);
            if ($snapshot['link_state'] === 'unlinked') {
                $this->fail();
            }
            DB::table('legacy_transfer_review_requests')->insert([
                'user_id' => $owner->getKey(), 'operation_id' => $operation,
                'encrypted_evidence' => Crypt::encryptString(json_encode([
                    'digest' => $digest, 'reason' => $reason, 'snapshot' => $snapshot,
                ], JSON_THROW_ON_ERROR)),
                'created_at' => now(),
            ]);
            return $this->receipt($operation, $snapshot, false);
        }, 3);
    }

    /** Quarantine is an operational hold, not an unlink or cash-flow classification. */
    public function quarantine(User $owner, string $movement, string $operation): array
    {
        if (! Str::isUuid($movement) || ! Str::isUuid($operation)) {
            $this->fail();
        }
        $operation = strtolower($operation);
        return DB::transaction(function () use ($owner, $movement, $operation): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $review = DB::table('legacy_transfer_review_requests')->where('user_id', $owner->getKey())
                ->where('operation_id', $operation)->first();
            if ($review === null) {
                $this->fail();
            }
            $receipt = json_decode(Crypt::decryptString($review->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
            $original = $receipt['snapshot'];
            if ($original['movement']['id'] !== strtolower($movement)
                || ! in_array($original['link_state'], ['flag_only', 'reciprocal_flags'], true)) {
                $this->fail();
            }
            $ids = [$original['movement']['id']];
            if ($original['link_state'] === 'reciprocal_flags') {
                $ids[] = $original['owned_target']['id'];
            }
            sort($ids);
            $prior = DB::table('legacy_transfer_quarantine')->where('user_id', $owner->getKey())
                ->where('review_operation_id', $operation)->orderBy('movement_id')->pluck('movement_id')->all();
            if ($prior !== []) {
                if ($prior !== $ids) {
                    $this->fail();
                }
                return $this->quarantineReceipt($operation, $ids, true);
            }
            $current = $this->snapshot($owner, $movement);
            // Revalidate all captured fields except the time of this read.
            unset($original['observed_at'], $current['observed_at']);
            if ($original !== $current) {
                $this->fail();
            }
            if (count($ids) === 2) {
                $peer = $this->snapshot($owner, $original['owned_target']['id']);
                if ($peer['link_state'] !== 'reciprocal_flags' || $peer['owned_target']['id'] !== $original['movement']['id']) {
                    $this->fail();
                }
            }
            if (DB::table('legacy_transfer_quarantine')->whereIn('movement_id', $ids)->exists()) {
                $this->fail();
            }
            DB::table('legacy_transfer_quarantine')->insert(array_map(fn (string $id) => [
                'user_id' => $owner->getKey(), 'movement_id' => $id,
                'review_operation_id' => $operation, 'created_at' => now(),
            ], $ids));
            return $this->quarantineReceipt($operation, $ids, false);
        }, 3);
    }

    private function quarantineReceipt(string $operation, array $ids, bool $replayed): array
    {
        return ['operation_id' => $operation, 'movement_ids' => $ids, 'status' => 'quarantined',
            'replayed' => $replayed, 'unlink_applied' => false, 'posting_authority' => false,
            'cash_flow_changed' => false];
    }

    private function receipt(string $operation, array $snapshot, bool $replayed): array
    {
        return ['operation_id' => $operation, 'status' => 'review_requested',
            'historical_snapshot' => $snapshot, 'replayed' => $replayed, 'posting_authority' => false,
            'unlink_applied' => false];
    }

    private function snapshot(User $owner, string $movement): array
    {
        if (! Str::isUuid($movement)) {
            $this->fail();
        }
        $row = Transaction::query()->where('user_id', $owner->getKey())->whereKey($movement)->lockForUpdate()->firstOrFail();
        // Inspect only owned rows. Foreign references affect the safety state
        // but no foreign identifier, financial fields or count are returned.
        $inbound = Transaction::query()->where('matched_transfer_id', $row->id)
            ->where('user_id', $owner->getKey())->orderBy('id')->limit(self::MAX_INBOUND + 1)->lockForUpdate()->get();
        $truncated = $inbound->count() > self::MAX_INBOUND;
        $inbound = $inbound->take(self::MAX_INBOUND);
        $foreignInbound = Transaction::query()->where('matched_transfer_id', $row->id)
            ->where('user_id', '<>', $owner->getKey())->exists();
        $target = $row->matched_transfer_id === null ? null : Transaction::query()
            ->where('user_id', $owner->getKey())->whereKey($row->matched_transfer_id)->lockForUpdate()->first();
        $unresolved = $foreignInbound || ($row->matched_transfer_id !== null && $target === null);
        $reciprocal = $target !== null && $target->id !== $row->id && $target->matched_transfer_id === $row->id
            && $target->is_internal_transfer && $row->is_internal_transfer && $inbound->count() === 1;
        $state = match (true) {
            $truncated, $unresolved => 'requires_review',
            $reciprocal => 'reciprocal_flags',
            $row->matched_transfer_id !== null, $inbound->isNotEmpty() => 'requires_review',
            $row->is_internal_transfer => 'flag_only',
            default => 'unlinked',
        };
        $describe = static fn (Transaction $tx): array => [
            'id' => $tx->id, 'date' => $tx->date->format('Y-m-d'),
            'amount' => (string) $tx->amount, 'currency' => $tx->currency,
            'type' => $tx->type, 'is_internal_transfer' => $tx->is_internal_transfer,
        ];
        return [
            'movement' => $describe($row), 'owned_target' => $target === null ? null : $describe($target),
            'owned_inbound_ids' => $inbound->pluck('id')->values()->all(),
            'link_state' => $state, 'scope_truncated' => $truncated,
            'current_window' => (new TransferWindowRegistry())->current($owner),
            'observed_at' => now()->toIso8601String(), 'qualified' => false, 'posting_authority' => false,
        ];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['review' => 'A consistent owned legacy review request is required.']);
    }
}
