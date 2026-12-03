<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\Asset;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit audit capture, never ledger posting or a qualified valuation. */
final class ValuationEvidenceReceipt
{
    private const MAX_PLAINTEXT_BYTES = 16000000;

    // Same Laravel 13.44.1 AES-256-CBC encryptString envelope as observation review evidence.
    private const MAX_CIPHERTEXT_BYTES = 28444644;

    /** Input has the same validated contract as the normal valuation preview. */
    public function record(User $owner, string $commandId, array $input): array
    {
        if (! Str::isUuid($commandId)) {
            $this->fail();
        }
        $commandId = strtolower($commandId);
        $known = new DateTimeImmutable($input['knowledge_cutoff']);
        $request = [
            'asset_id' => strtolower($input['asset_id']), 'basis' => $input['basis'],
            'source_currency' => $input['source_currency'], 'report_currency' => $input['report_currency'],
            'currency_scale' => (int) $input['currency_scale'], 'effective_cutoff' => $input['effective_cutoff'],
            'knowledge_cutoff' => $this->instant($known),
            'cash_policy_id' => isset($input['cash_policy_id']) ? strtolower($input['cash_policy_id']) : null,
            'quantity_policy_id' => isset($input['quantity_policy_id']) ? strtolower($input['quantity_policy_id']) : null,
            'quote_policy_id' => isset($input['quote_policy_id']) ? strtolower($input['quote_policy_id']) : null,
            'fx_revision_id' => isset($input['fx_revision_id']) ? strtolower($input['fx_revision_id']) : null,
            'fx_max_age_days' => isset($input['fx_max_age_days']) ? (int) $input['fx_max_age_days'] : null,
        ];
        $digest = hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $commandId, $request, $digest, $known): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $prior = $this->boundedRow(DB::table('valuation_evidence_receipts')->where('user_id', $owner->getKey())->where('command_id', $commandId));
            if ($prior !== null) {
                if (! hash_equals($prior->request_digest, $digest)) {
                    $this->fail();
                }
                return $this->decode($prior) + ['replayed' => true];
            }
            if ($known > now() || ! Asset::query()->where('user_id', $owner->getKey())->whereKey($request['asset_id'])->exists()) {
                $this->fail();
            }
            $service = new EvidenceValuationService();
            $args = [$owner, $request['asset_id'], $request['source_currency'], $request['report_currency'],
                $request['currency_scale'], $request['effective_cutoff'], new DateTimeImmutable($request['knowledge_cutoff'])];
            $fx = [$request['fx_revision_id'], $request['fx_max_age_days'], true];
            $result = match ($request['basis']) {
                'cash' => $service->cashPreview(...array_merge($args, [$request['cash_policy_id']], $fx)),
                'position' => $service->positionPreview(...array_merge($args, [$request['quantity_policy_id'], $request['quote_policy_id']], $fx)),
                default => $this->fail(),
            };
            $evidence = $result['capture_evidence'];
            unset($result['capture_evidence']);
            foreach ($evidence as $item) {
                if (count($item['selection']['candidates']) > 10000) {
                    $this->fail();
                }
            }
            return $this->persist($owner, $commandId, $request, $digest, 'declared_valuation_v1', $result, $evidence);
        }, 3);
    }

    /** Capture current document evidence, not a reconstruction as of a historical knowledge instant. */
    public function recordReviewed(User $owner, string $commandId, array $input): array
    {
        if (! Str::isUuid($commandId) || ! Str::isUuid($input['asset_id'])) {
            $this->fail();
        }
        $commandId = strtolower($commandId);
        $request = ['asset_id' => strtolower($input['asset_id']), 'basis' => 'reviewed_cash',
            'report_currency' => $input['report_currency'], 'currency_scale' => (int) $input['currency_scale'],
            'effective_cutoff' => $input['effective_cutoff'], 'max_age_days' => (int) $input['max_age_days']];
        $digest = hash('sha256', json_encode($request, JSON_THROW_ON_ERROR));
        return DB::transaction(function () use ($owner, $commandId, $request, $digest): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $prior = $this->boundedRow(DB::table('valuation_evidence_receipts')->where('user_id', $owner->getKey())->where('command_id', $commandId));
            if ($prior !== null) {
                if (! hash_equals($prior->request_digest, $digest)) {
                    $this->fail();
                }
                return $this->decode($prior) + ['replayed' => true];
            }
            if (! Asset::query()->where('user_id', $owner->getKey())->whereKey($request['asset_id'])->exists()) {
                $this->fail();
            }
            $result = (new EvidenceValuationService())->reviewedCashPreview($owner, $request['asset_id'],
                $request['report_currency'], $request['currency_scale'], $request['effective_cutoff'], $request['max_age_days'], true);
            $evidence = $result['capture_evidence'];
            unset($result['capture_evidence']);
            return $this->persist($owner, $commandId, $request, $digest, 'reviewed_closing_v1', $result, $evidence);
        }, 3);
    }

    private function persist(User $owner, string $commandId, array $request, string $digest, string $algorithm, array $result, array $evidence): array
    {
            $id = (string) Str::uuid();
            $captured = $this->instant(now()->toDateTimeImmutable());
            $payload = ['format_version' => 1, 'algorithm' => $algorithm,
                'id' => $id, 'user_id' => (int) $owner->getKey(), 'command_id' => $commandId,
                'captured_at' => $captured, 'request' => $request, 'result' => $result, 'evidence' => $evidence];
            $plain = json_encode($payload, JSON_THROW_ON_ERROR);
            if (strlen($plain) > self::MAX_PLAINTEXT_BYTES) {
                $this->fail();
            }
            $encrypted = Crypt::encryptString($plain);
            if (strlen($encrypted) > self::MAX_CIPHERTEXT_BYTES) {
                $this->fail();
            }
            DB::table('valuation_evidence_receipts')->insert([
                'id' => $id, 'user_id' => $owner->getKey(), 'asset_id' => $request['asset_id'], 'command_id' => $commandId,
                'captured_at' => $captured, 'request_digest' => $digest, 'evidence_digest' => hash('sha256', $plain),
                'encrypted_evidence' => $encrypted,
            ]);
            $row = $this->boundedRow(DB::table('valuation_evidence_receipts')->where('id', $id));
            return $this->decode($row) + ['replayed' => false];
    }

    public function read(User $owner, string $id): array
    {
        $row = $this->boundedRow(DB::table('valuation_evidence_receipts')->where('user_id', $owner->getKey())->where('id', $id));
        abort_if($row === null, 404);
        return $this->decode($row);
    }

    private function boundedRow(Builder $query): ?object
    {
        return $query->select(['id', 'user_id', 'asset_id', 'command_id', 'captured_at', 'request_digest', 'evidence_digest'])
            ->selectRaw('CASE WHEN octet_length(encrypted_evidence) <= ? THEN encrypted_evidence ELSE NULL END AS encrypted_evidence',
                [self::MAX_CIPHERTEXT_BYTES])->first();
    }

    private function decode(object $row): array
    {
        // A suppressed or invalid ciphertext is a failed receipt, never missing evidence.
        if (! is_string($row->encrypted_evidence) || strlen($row->encrypted_evidence) > self::MAX_CIPHERTEXT_BYTES) {
            $this->fail();
        }
        try {
            $plain = Crypt::decryptString($row->encrypted_evidence);
            if (strlen($plain) > self::MAX_PLAINTEXT_BYTES) {
                $this->fail();
            }
            $p = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
            if (! hash_equals($row->evidence_digest, hash('sha256', $plain))
                || ($p['format_version'] ?? null) !== 1 || ! in_array($p['algorithm'] ?? null, ['declared_valuation_v1', 'reviewed_closing_v1'], true)
                || ($p['id'] ?? null) !== $row->id || ($p['user_id'] ?? null) !== (int) $row->user_id
                || ($p['command_id'] ?? null) !== $row->command_id
                || ($p['captured_at'] ?? null) !== $this->instant(new DateTimeImmutable($row->captured_at))
                || ($p['request']['asset_id'] ?? null) !== $row->asset_id
                || ! hash_equals($row->request_digest, hash('sha256', json_encode($p['request'], JSON_THROW_ON_ERROR)))
                || ($p['result']['qualified'] ?? null) !== false || ($p['result']['posting_authority'] ?? null) !== false
                || ! array_key_exists('qualified_amount', $p['result']) || $p['result']['qualified_amount'] !== null) {
                $this->fail();
            }
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        if ($p['algorithm'] === 'reviewed_closing_v1') {
            if (($p['request']['basis'] ?? null) !== 'reviewed_cash') {
                $this->fail();
            }
            $request = $p['request'];
            $reproduced = (new EvidenceValuationService())->reviewedCashFromCandidates($p['evidence'],
                $request['report_currency'], $request['currency_scale'], $request['effective_cutoff'], $request['max_age_days']);
            if ($reproduced !== $p['result']) {
                $this->fail();
            }
            // Keep the original result, with a bounded summary rather than copying all source candidates.
            $result = $p['result'];
            $result['snapshot_count'] = count($result['snapshots']);
            unset($result['snapshots']);
            return ['id' => $row->id, 'captured_at' => $p['captured_at'], 'algorithm' => $p['algorithm'],
                'basis' => 'original_valuation_receipt', 'request' => $request, 'result' => $result,
                'inputs' => ['reviewed_cash_balance' => ['candidate_count' => count($p['evidence']),
                    'latest_candidate_count' => $result['snapshot_count']]],
                'current_validity' => null, 'qualified' => false, 'posting_authority' => false];
        }
        $inputs = [];
        foreach ($p['evidence'] as $metric => $item) {
            $selection = $item['selection'];
            $inputs[$metric] = ['policy' => $item['policy'], 'selected' => $selection['selected'],
                'candidate_count' => count($selection['candidates']), 'pin' => $selection['pin'],
                'discrepancies' => $selection['discrepancies']];
        }
        // Verify the exact captured arithmetic, never recompute the selection from current sources.
        $result = $p['result'];
        $values = array_map(fn (array $input) => $input['selected']['value'] ?? null, $inputs);
        if ($result['missing'] === []) {
            $exact = $p['request']['basis'] === 'cash' ? $values['cash_balance'] : bcmul($values['quantity'], $values['quote'], 36);
            if ($result['fx'] !== null) {
                $exact = bcmul($exact, $result['fx']['rate'], 54);
            }
            $amount = bcround($exact, $p['request']['currency_scale'], \RoundingMode::HalfEven);
            if ($result['unrounded_estimate'] !== $exact || $result['estimate_amount'] !== $amount
                || $result['estimate_minor'] !== bcmul($amount, '1'.str_repeat('0', $p['request']['currency_scale']), 0)) {
                $this->fail();
            }
        } elseif ($result['unrounded_estimate'] !== null || $result['estimate_amount'] !== null || $result['estimate_minor'] !== null) {
            $this->fail();
        }
        return ['id' => $row->id, 'captured_at' => $p['captured_at'], 'algorithm' => $p['algorithm'],
            'basis' => 'original_valuation_receipt', 'request' => $p['request'], 'result' => $result,
            'inputs' => $inputs, 'current_validity' => null, 'qualified' => false, 'posting_authority' => false];
    }

    private function instant(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['valuation_receipt' => 'A consistent owned valuation receipt and command are required.']);
    }
}
