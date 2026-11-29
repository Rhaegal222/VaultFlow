<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** BR-02/CON-03: journal-only immutable month snapshots, not verified bank completeness. */
final class AccountingPeriodService
{
    public function closeJournalMonth(User $owner, string $assetId, string $month, string $operationKey, string $reason): array
    {
        $start = $this->monthStart($month);
        $next = DateRange::date($start)->modify('+1 month')->format('Y-m-d');
        $reason = trim($reason);
        if (! Str::isUuid($assetId) || strtolower($assetId) !== $assetId
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || $reason === '' || strlen($reason) > 1024 || $next > gmdate('Y-m-d')) {
            $this->fail('Invalid journal month closure command.');
        }
        $digest = hash('sha256', json_encode([1, 'journal_only', $assetId, $month, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $assetId, $start, $next, $operationKey, $reason, $digest): array {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            Asset::query()->where('user_id', $ownerId)->whereKey($assetId)->lockForUpdate()->firstOrFail();
            $existing = DB::table('ledger_period_closures')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->payload_digest, $digest)) {
                    $this->fail('Closure operation key already used with a different payload.');
                }

                return $this->result($existing, true);
            }
            $account = DB::table('ledger_accounts')->where('user_id', $ownerId)->where('asset_id', $assetId)->first();
            $opening = DB::table('ledger_postings')->where('user_id', $ownerId)->where('asset_id', $assetId)->where('kind', 'opening')->first();
            if ($account === null || $opening === null) {
                $this->fail('An explicit opening is required.');
            }
            $previous = DB::table('ledger_period_closures')->where('user_id', $ownerId)->where('asset_id', $assetId)->orderByDesc('month_start')->first();
            if ($previous === null) {
                if ($opening->booked_on !== $start) {
                    $this->fail('The first closure requires a month-start opening.');
                }
                $openingMinor = (string) $opening->delta_minor;
            } else {
                if (DateRange::date($previous->month_start)->modify('+1 month')->format('Y-m-d') !== $start) {
                    $this->fail('Journal months must close in sequence.');
                }
                $openingMinor = (string) $previous->closing_minor;
            }
            $entries = DB::table('ledger_entries')->where('user_id', $ownerId)->where('asset_id', $assetId);
            $total = (clone $entries)->where('booked_on', '<', $next)->selectRaw('SUM(delta_minor)::text AS total')->first()->total;
            if ($total === null || bccomp($total, (string) PHP_INT_MAX, 0) > 0 || bccomp($total, (string) -PHP_INT_MAX, 0) < 0) {
                $this->fail('Closing balance is outside the supported range.');
            }
            $count = (clone $entries)->where('booked_on', '>=', $start)->where('booked_on', '<', $next)->where('kind', '<>', 'opening')->count();
            $id = (string) Str::uuid();
            DB::table('ledger_period_closures')->insert([
                'id' => $id, 'user_id' => $ownerId, 'asset_id' => $assetId, 'month_start' => $start,
                'currency' => $account->currency, 'currency_scale' => $account->currency_scale,
                'opening_minor' => $openingMinor, 'closing_minor' => $total, 'entry_count' => $count,
                'operation_key' => $operationKey, 'payload_digest' => $digest, 'encrypted_reason' => Crypt::encryptString($reason),
                'basis' => 'journal_only',
            ]);

            return $this->result(DB::table('ledger_period_closures')->where('id', $id)->first(), false);
        }, 3);
    }

    /** Null denotes no immutable journal closure, not a zero or complete month. */
    public function snapshot(User $owner, string $assetId, string $month): ?array
    {
        $start = $this->monthStart($month);
        if (! Str::isUuid($assetId)) {
            $this->fail('Invalid account identity.');
        }
        Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->firstOrFail();
        $row = DB::table('ledger_period_closures')->where('user_id', $owner->getKey())
            ->where('asset_id', $assetId)->where('month_start', $start)->first();

        return $row === null ? null : $this->result($row, false);
    }

    private function result(object $row, bool $replayed): array
    {
        return [
            'id' => $row->id, 'asset_id' => $row->asset_id, 'month_start' => $row->month_start,
            'currency' => $row->currency, 'scale' => (int) $row->currency_scale,
            'opening_minor' => (int) $row->opening_minor, 'closing_minor' => (int) $row->closing_minor,
            'entry_count' => (int) $row->entry_count, 'closed_at' => $row->closed_at,
            'basis' => 'journal_only', 'coverage' => 'unknown', 'verified' => false, 'replayed' => $replayed,
        ];
    }

    private function monthStart(string $month): string
    {
        if (! preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month) || str_starts_with($month, '0000')) {
            $this->fail('A valid calendar month is required.');
        }

        return $month.'-01';
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['period' => $message]);
    }
}
