<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingReceipt;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OverflowException;

/** Isolated internal manual journal. Not yet a public API, P2 adapter or legacy cutover. */
final class LedgerJournal
{
    public function __construct(private readonly LedgerDelta $math) {}

    public function post(User $owner, ManualLedgerCommand $command): PostingReceipt
    {
        return DB::transaction(function () use ($owner, $command): PostingReceipt {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $ids = [$command->assetId];
            if ($command->counterAssetId !== null) {
                $ids[] = $command->counterAssetId;
            }
            sort($ids, SORT_STRING);
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if ($owned !== $ids) {
                $this->fail('Owned accounts are required.');
            }
            $existing = DB::table('ledger_postings')->where('user_id', $ownerId)
                ->where('operation_key', $command->operationKey)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->payload_digest, $command->digest())) {
                    $this->fail('Operation key already used with a different payload.');
                }

                return new PostingReceipt($existing->id, true);
            }
            if ($command->bookedOn > gmdate('Y-m-d')) {
                $this->fail('Future posting dates are not supported.');
            }
            $counterDelta = null;
            $amount = $command->amount;
            if ($command->kind === LedgerOperation::Opening) {
                if ($this->account($ownerId, $command->assetId) !== null) {
                    $this->fail('Account has already been opened.');
                }
                DB::table('ledger_accounts')->insert([
                    'user_id' => $ownerId, 'asset_id' => $command->assetId,
                    'currency' => $amount->currency, 'currency_scale' => $amount->scale,
                ]);
                $delta = $amount;
            } else {
                $current = $this->currentForWrite($ownerId, $command->assetId, $amount, $command->bookedOn);
                $delta = match ($command->kind) {
                    LedgerOperation::Deposit => $this->math->deposit($amount),
                    LedgerOperation::Withdrawal => $this->math->withdrawal($amount),
                    LedgerOperation::Set => $this->setDelta($current, $command),
                    LedgerOperation::Transfer => $this->math->withdrawal($amount),
                    default => throw new \LogicException('Unsupported operation.'),
                };
                $this->math->apply($current, $delta);
                if ($command->kind === LedgerOperation::Transfer) {
                    $counter = $this->currentForWrite($ownerId, $command->counterAssetId, $amount, $command->bookedOn);
                    $legs = $this->math->transfer($command->assetId, $command->counterAssetId, $current, $counter, $amount);
                    $delta = $legs['outflow'];
                    $counterDelta = $legs['inflow']->minor;
                }
            }

            $id = (string) Str::uuid();
            DB::table('ledger_postings')->insert([
                'id' => $id, 'user_id' => $ownerId, 'operation_key' => $command->operationKey,
                'payload_digest' => $command->digest(), 'kind' => $command->kind->value,
                'asset_id' => $command->assetId, 'delta_minor' => $delta->minor,
                'counter_asset_id' => $command->counterAssetId, 'counter_delta_minor' => $counterDelta,
                'currency' => $amount->currency, 'currency_scale' => $amount->scale,
                'booked_on' => $command->bookedOn, 'effective_on' => $command->bookedOn,
                'provenance' => 'manual_declared', 'contract_version' => 1,
            ]);

            return new PostingReceipt($id, false);
        }, 3);
    }

    /** Append the exact inverse of a non-opening manual posting, never mutate history. */
    public function reverse(User $owner, string $postingId, string $operationKey, string $bookedOn, string $reason): PostingReceipt
    {
        DateRange::date($bookedOn);
        $reason = trim($reason);
        if (! Str::isUuid($postingId) || strtolower($postingId) !== $postingId
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || $reason === '' || strlen($reason) > 1024) {
            $this->fail('Invalid reversal command.');
        }
        $digest = hash('sha256', json_encode([1, 'reversal', $postingId, $bookedOn, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $postingId, $operationKey, $bookedOn, $reason, $digest): PostingReceipt {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $original = DB::table('ledger_postings')->where('user_id', $ownerId)->where('id', $postingId)->first();
            if ($original === null) {
                throw new ModelNotFoundException();
            }
            $ids = array_values(array_filter([$original->asset_id, $original->counter_asset_id]));
            sort($ids, SORT_STRING);
            $owned = Asset::query()->where('user_id', $ownerId)->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->pluck('id')->all();
            if ($owned !== $ids) {
                $this->fail('Owned accounts are required.');
            }
            $existing = DB::table('ledger_postings')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($existing !== null) {
                if (! hash_equals($existing->payload_digest, $digest)) {
                    $this->fail('Operation key already used with a different payload.');
                }

                return new PostingReceipt($existing->id, true);
            }
            if (in_array($original->kind, ['opening', 'reversal'], true)
                || $bookedOn < $original->booked_on || $bookedOn > gmdate('Y-m-d')
                || DB::table('ledger_postings')->where('user_id', $ownerId)->where('reversal_of', $postingId)->exists()) {
                $this->fail('Posting cannot be reversed under the current journal contract.');
            }
            $delta = $this->math->reverse(new MinorAmount((int) $original->delta_minor, $original->currency, (int) $original->currency_scale));
            $current = $this->currentForWrite($ownerId, $original->asset_id, $delta, $bookedOn);
            $this->math->apply($current, $delta);
            $counterDelta = null;
            if ($original->counter_asset_id !== null) {
                $inverse = $this->math->reverse(new MinorAmount((int) $original->counter_delta_minor, $original->currency, (int) $original->currency_scale));
                $counter = $this->currentForWrite($ownerId, $original->counter_asset_id, $inverse, $bookedOn);
                $this->math->apply($counter, $inverse);
                $counterDelta = $inverse->minor;
            }
            $id = (string) Str::uuid();
            DB::table('ledger_postings')->insert([
                'id' => $id, 'user_id' => $ownerId, 'operation_key' => $operationKey,
                'payload_digest' => $digest, 'kind' => 'reversal',
                'asset_id' => $original->asset_id, 'delta_minor' => $delta->minor,
                'counter_asset_id' => $original->counter_asset_id, 'counter_delta_minor' => $counterDelta,
                'currency' => $original->currency, 'currency_scale' => $original->currency_scale,
                'booked_on' => $bookedOn, 'effective_on' => $original->effective_on,
                'provenance' => 'manual_declared', 'contract_version' => 1,
                'reversal_of' => $postingId, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);

            return new PostingReceipt($id, false);
        }, 3);
    }

    /** Null denotes missing opening evidence at the requested cutoffs, not a zero balance. */
    public function balance(User $owner, string $assetId, ?string $bookedThrough = null, ?DateTimeImmutable $knownThrough = null): ?MinorAmount
    {
        if ($bookedThrough !== null) {
            DateRange::date($bookedThrough);
        }
        if (! Str::isUuid($assetId)) {
            $this->fail('Invalid account identity.');
        }

        return DB::transaction(function () use ($owner, $assetId, $bookedThrough, $knownThrough): ?MinorAmount {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            Asset::query()->where('user_id', $ownerId)->whereKey($assetId)->firstOrFail();
            $account = $this->account($ownerId, $assetId);
            if ($account === null) {
                return null;
            }

            return $this->project($account, $bookedThrough, $knownThrough);
        }, 3);
    }

    private function account(int $ownerId, string $assetId): ?object
    {
        return DB::table('ledger_accounts')->where('user_id', $ownerId)->where('asset_id', $assetId)->first();
    }

    private function currentForWrite(int $ownerId, string $assetId, MinorAmount $amount, string $date): MinorAmount
    {
        $account = $this->account($ownerId, $assetId);
        if ($account === null) {
            $this->fail('An explicit opening is required.');
        }
        if ($account->currency !== $amount->currency || (int) $account->currency_scale !== $amount->scale) {
            $this->fail('Incompatible account denomination.');
        }
        $latest = DB::table('ledger_entries')->where('user_id', $ownerId)->where('asset_id', $assetId)->max('booked_on');
        if ($latest === null || $latest > $date) {
            $this->fail('Backdated posting requires the future period adjustment contract.');
        }
        $current = $this->project($account);
        if ($current === null) {
            $this->fail('Missing opening posting.');
        }

        return $current;
    }

    private function setDelta(MinorAmount $current, ManualLedgerCommand $command): MinorAmount
    {
        if ($current->minor !== $command->expectedCurrentMinor) {
            $this->fail('SET expected balance has changed.');
        }

        return $this->math->set($current, $command->amount);
    }

    private function project(object $account, ?string $bookedThrough = null, ?DateTimeImmutable $knownThrough = null): ?MinorAmount
    {
        $query = DB::table('ledger_entries')->where('user_id', $account->user_id)->where('asset_id', $account->asset_id);
        if ($bookedThrough !== null) {
            $query->where('booked_on', '<=', $bookedThrough);
        }
        if ($knownThrough !== null) {
            $query->where('recorded_at', '<=', $knownThrough->format('Y-m-d H:i:s.uP'));
        }
        $result = $query->selectRaw("SUM(delta_minor)::text AS total, count(*) FILTER (WHERE kind = 'opening') AS openings")->first();
        if ((int) $result->openings !== 1) {
            return null;
        }
        $total = (string) $result->total;
        if (bccomp($total, (string) PHP_INT_MAX, 0) > 0 || bccomp($total, (string) -PHP_INT_MAX, 0) < 0) {
            throw new OverflowException('Journal balance exceeds the supported minor-unit range.');
        }

        return new MinorAmount((int) $total, $account->currency, (int) $account->currency_scale);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['ledger' => $message]);
    }
}
