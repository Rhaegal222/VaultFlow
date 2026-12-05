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
            if (! is_array($p) || ! is_array($p['request'] ?? null)
                || ! is_array($p['result'] ?? null) || ! is_array($p['evidence'] ?? null)
                || ! hash_equals($row->evidence_digest, hash('sha256', $plain))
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
            $request = $p['request'];
            $this->validateReviewed($request, $p['evidence'], $p['captured_at']);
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
        $this->validateDeclared($p['request'], $p['result'], $p['evidence'], $p['captured_at']);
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


    /** Validate captured document lineage shape without consulting current sources. */
    private function validateReviewed(array $request, array $evidence, string $capturedAt): void
    {
        if (($request['basis'] ?? null) !== 'reviewed_cash'
            || ! is_string($request['report_currency'] ?? null) || ! preg_match('/^[A-Z]{3}$/D', $request['report_currency'])
            || ! is_int($request['currency_scale'] ?? null) || $request['currency_scale'] < 0 || $request['currency_scale'] > 18
            || ! is_int($request['max_age_days'] ?? null) || $request['max_age_days'] < 0 || $request['max_age_days'] > 36500
            || ! is_string($request['effective_cutoff'] ?? null) || ! array_is_list($evidence) || count($evidence) > 10000) {
            $this->fail();
        }
        try {
            $cutoff = $this->receiptDate($request['effective_cutoff']);
            $captured = $this->receiptInstant($capturedAt);
            foreach ($evidence as $candidate) {
                if (! is_array($candidate) || ! is_string($candidate['effective_on'] ?? null)
                    || \App\Data\Reconciliation\DateRange::date($candidate['effective_on']) > $cutoff
                    || ($candidate['account_binding'] ?? null) !== 'owner_declared'
                    || ($candidate['provenance'] ?? null) !== 'reviewed_statement'
                    || ($candidate['basis'] ?? null) !== 'current_document_snapshot'
                    || ! is_string($candidate['known_at'] ?? null) || ! is_string($candidate['document_reviewed_at'] ?? null)
                    || ! in_array($candidate['ingestion_status'] ?? null, ['staged', 'requires_review'], true)) {
                    $this->fail();
                }
                $known = $this->receiptInstant($candidate['known_at']);
                // Legacy document review timestamps may be zone-less UTC (application clock).
                $reviewText = $candidate['document_reviewed_at'];
                if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2} [0-9]{2}:[0-9]{2}:[0-9]{2}(?:[.][0-9]{1,6})?$/D', $reviewText)) {
                    $reviewText .= '+00:00';
                }
                $reviewed = $this->receiptInstant($reviewText);
                if ($reviewed > $known || $known > $captured) {
                    $this->fail();
                }
                foreach (['id', 'statement_import_id', 'document_extraction_id', 'document_review_id'] as $field) {
                    if (! is_string($candidate[$field] ?? null) || ! Str::isUuid($candidate[$field])) {
                        $this->fail();
                    }
                }
            }
        } catch (\InvalidArgumentException) {
            $this->fail();
        }
    }

    /** Bind captured declared inputs to their original request, not today's registry. */
    private function validateDeclared(array $request, array $result, array $evidence, string $capturedAt): void
    {
        $basis = $request['basis'] ?? null;
        $metrics = match ($basis) {
            'cash' => ['cash_balance' => 'cash_policy_id'],
            'position' => ['quantity' => 'quantity_policy_id', 'quote' => 'quote_policy_id'],
            default => $this->fail(),
        };
        $source = $request['source_currency'] ?? null;
        $report = $request['report_currency'] ?? null;
        $scale = $request['currency_scale'] ?? null;
        if (! is_string($source) || ! preg_match('/^[A-Z]{3}$/D', $source)
            || ! is_string($report) || ! preg_match('/^[A-Z]{3}$/D', $report)
            || ! is_int($scale) || $scale < 0 || $scale > 18
            || ! is_string($request['effective_cutoff'] ?? null) || ! is_string($request['knowledge_cutoff'] ?? null)
            || array_keys($evidence) !== array_keys($metrics)
            || ($result['basis'] ?? null) !== ($basis === 'cash' ? 'cash_snapshot' : 'quantity_quote')
            || ($result['currency'] ?? null) !== $report || ($result['source_currency'] ?? null) !== $source
            || ($result['currency_scale'] ?? null) !== $scale
            || ($result['effective_cutoff'] ?? null) !== $request['effective_cutoff']
            || ($result['knowledge_cutoff'] ?? null) !== $request['knowledge_cutoff']
            || ($result['rounding'] ?? null) !== 'half_even') {
            $this->fail();
        }
        $asOf = $this->receiptDate($request['effective_cutoff']);
        $known = $this->receiptInstant($request['knowledge_cutoff']);
        if ($known > $this->receiptInstant($capturedAt)) {
            $this->fail();
        }
        $dates = [];
        $stale = false;
        $components = $missing = $discrepancies = [];
        foreach ($metrics as $metric => $policyKey) {
            $item = $evidence[$metric];
            if (! is_array($item) || ! is_array($item['policy'] ?? null) || ! is_array($item['selection'] ?? null)) {
                $this->fail();
            }
            $policy = $item['policy'];
            $selection = $item['selection'];
            $policyId = $request[$policyKey] ?? null;
            if (! is_string($policyId) || ! Str::isUuid($policyId)
                || ($policy['id'] ?? null) !== $policyId || ($selection['policy_id'] ?? null) !== $policyId
                || ! is_int($policy['version'] ?? null) || $policy['version'] < 1
                || ($selection['policy_version'] ?? null) !== $policy['version']
                || ($selection['effective_cutoff'] ?? null) !== $request['effective_cutoff']
                || ($selection['knowledge_cutoff'] ?? null) !== $request['knowledge_cutoff']
                || ($selection['qualified'] ?? null) !== false
                || ($selection['basis'] ?? null) !== 'declared_source_preferences'
                || ! is_array($selection['candidates'] ?? null) || ! array_is_list($selection['candidates'])
                || count($selection['candidates']) > 10000
                || ! is_array($selection['discrepancies'] ?? null) || ! array_is_list($selection['discrepancies'])
                || count($selection['discrepancies']) > 9999
                || ! array_key_exists('selected', $selection) || ! array_key_exists('pin', $selection)) {
                $this->fail();
            }
            $maxAge = $policy['max_age_days'] ?? null;
            if (! is_int($maxAge) || $maxAge < 0 || $maxAge > 36500) {
                $this->fail();
            }
            foreach (['manual_rank', 'estimate_rank'] as $rankKey) {
                if (! is_int($policy[$rankKey] ?? null) || $policy[$rankKey] < 0 || $policy[$rankKey] > 100) {
                    $this->fail();
                }
            }
            if (! is_bool($policy['fresh_first'] ?? null)) {
                $this->fail();
            }
            $ids = $sources = $streams = [];
            foreach ($selection['candidates'] as $candidate) {
                if (! is_array($candidate) || ! is_string($candidate['revision_id'] ?? null)
                    || ! Str::isUuid($candidate['revision_id']) || isset($ids[$candidate['revision_id']])
                    || ($candidate['metric'] ?? null) !== $metric || ! array_key_exists('currency', $candidate)
                    || $candidate['currency'] !== ($metric === 'quantity' ? null : $source)
                    || ($candidate['qualified'] ?? null) !== false || ! array_key_exists('value', $candidate)
                    || ($candidate['value'] !== null && ! $this->isDecimal($candidate['value']))) {
                    $this->fail();
                }
                $this->validateRevisionState($candidate, 'value');
                if (! $this->canonicalUuid($candidate['revision_id'])
                    || ! $this->canonicalUuid($candidate['source_id'] ?? null)
                    || ! $this->canonicalUuid($candidate['stream_id'] ?? null)
                    || isset($sources[$candidate['source_id']]) || isset($streams[$candidate['stream_id']])
                    || ! in_array($candidate['provenance'] ?? null, ['manual', 'estimate'], true)
                    || ($candidate['unit'] ?? null) !== ($metric === 'quantity' ? 'units' : 'money')
                    || ($candidate['rank'] ?? null) !== $policy[$candidate['provenance'].'_rank']
                    || ($metric === 'quote' && $candidate['value'] !== null && str_starts_with($candidate['value'], '-'))) {
                    $this->fail();
                }
                $this->validateClock($candidate, $asOf, $known, $maxAge);
                $sources[$candidate['source_id']] = true;
                $streams[$candidate['stream_id']] = true;
                $ids[$candidate['revision_id']] = $candidate;
            }
            $selected = $selection['selected'];
            if (($selected === null && $ids !== []) || ($selected !== null
                && (! is_array($selected) || ! is_string($selected['revision_id'] ?? null)
                    || ($ids[$selected['revision_id']] ?? null) !== $selected))) {
                $this->fail();
            }
            if (($selection['status'] ?? null) !== (($selected['value'] ?? null) === null ? 'unknown' : 'selected')) {
                $this->fail();
            }
            $pin = $selection['pin'];
            if ($pin !== null) {
                if (! is_array($pin) || ! $this->canonicalUuid($pin['id'] ?? null)
                    || ($pin['revision_id'] ?? null) !== ($selected['revision_id'] ?? null)
                    || ($selected['value'] ?? null) === null
                    || ! is_int($pin['version'] ?? null) || $pin['version'] < 1 || $pin['version'] > 2147483647) {
                    $this->fail();
                }
                $from = $this->receiptDate($pin['valid_from'] ?? null);
                $through = $this->receiptDate($pin['valid_through'] ?? null);
                if ($from > $through || $asOf < $from || $asOf > $through
                    || $this->receiptDate($selected['effective_on']) > $from) {
                    $this->fail();
                }
            }
            $this->validateCapturedSelection($selection, $policy);
            $components[$metric] = [
                'policy_id' => $policyId, 'policy_version' => $policy['version'],
                'revision_id' => $selected['revision_id'] ?? null, 'effective_on' => $selected['effective_on'] ?? null,
                'known_at' => $selected['known_at'] ?? null, 'verified_at' => $selected['verified_at'] ?? null,
                'freshness' => $selected['freshness'] ?? 'unknown', 'pin_id' => $pin['id'] ?? null,
            ];
            if (($selected['value'] ?? null) === null) {
                $missing[] = $metric;
            } else {
                $dates[] = $selected['effective_on'];
            }
            $stale = $stale || ($selected['freshness'] ?? null) === 'stale';
            $others = [];
            foreach ($selection['discrepancies'] as $conflict) {
                if (! is_array($conflict) || ($selected['value'] ?? null) === null
                    || ($conflict['selected_revision_id'] ?? null) !== $selected['revision_id']
                    || ! is_string($conflict['other_revision_id'] ?? null)
                    || ! isset($ids[$conflict['other_revision_id']]) || $conflict['other_revision_id'] === $selected['revision_id']
                    || isset($others[$conflict['other_revision_id']])) {
                    $this->fail();
                }
                $others[$conflict['other_revision_id']] = true;
                $discrepancies[] = ['metric' => $metric] + $conflict;
            }
        }
        if (! array_key_exists('fx', $result)) {
            $this->fail();
        }
        $fx = $result['fx'];
        $fxId = $request['fx_revision_id'] ?? null;
        $fxAge = $request['fx_max_age_days'] ?? null;
        if (($fxId === null) !== ($fxAge === null)
            || ($fxId !== null && (! is_string($fxId) || ! Str::isUuid($fxId) || ! is_int($fxAge) || $fxAge < 0 || $fxAge > 36500))
            || ($source === $report && ($fx !== null || $fxId !== null))
            || ($fx !== null && (! is_array($fx) || $fxId === null || ($fx['revision_id'] ?? null) !== $fxId
                || ($fx['base_currency'] ?? null) !== $source || ($fx['quote_currency'] ?? null) !== $report
                || ($fx['max_age_days'] ?? null) !== $fxAge || ($fx['qualified'] ?? null) !== false
                || ! array_key_exists('rate', $fx) || ($fx['rate'] !== null
                    && (! $this->isDecimal($fx['rate']) || bccomp($fx['rate'], '0', 18) <= 0))))) {
            $this->fail();
        }
        if ($fx !== null) {
            $this->validateRevisionState($fx, 'rate');
            if (! $this->canonicalUuid($fx['revision_id']) || ! $this->canonicalUuid($fx['source_id'] ?? null)
                || ($fx['provenance'] ?? null) !== 'declared'
                || ! in_array($fx['evidence_integrity'] ?? null, ['legacy_command_digest', 'authenticated_revision_binding'], true)) {
                $this->fail();
            }
            $this->validateClock($fx, $asOf, $known, $fxAge);
            if ($fx['rate'] !== null) {
                $dates[] = $fx['effective_on'];
                $stale = $stale || $fx['freshness'] === 'stale';
            }
        }
        if ($source !== $report && ($fx['rate'] ?? null) === null) {
            $missing[] = 'fx';
        }
        if (($result['components'] ?? null) !== $components || ($result['discrepancies'] ?? null) !== $discrepancies
            || ($result['missing'] ?? null) !== $missing
            || ($result['status'] ?? null) !== ($missing === [] ? 'estimate' : 'unknown')
            || ! array_key_exists('effective_on', $result)
            || $result['effective_on'] !== ($missing === [] ? min($dates) : null)
            || ($result['freshness'] ?? null) !== ($stale ? 'stale' : ($missing === [] ? 'fresh' : 'unknown'))) {
            $this->fail();
        }
        foreach (['unrounded_estimate', 'estimate_amount', 'estimate_minor'] as $field) {
            if (! array_key_exists($field, $result)) {
                $this->fail();
            }
        }
    }

    /** Reproduce the v1 selection over retained candidates only, not current registry data. */
    private function validateCapturedSelection(array $selection, array $policy): void
    {
        $ranked = $selection['candidates'];
        // Verify adjacent ordering in O(n); all candidate fields have already been validated.
        $previous = null;
        foreach ($ranked as $candidate) {
            if ($previous !== null) {
                $order = $policy['fresh_first'] && $previous['freshness'] !== $candidate['freshness']
                    ? ($previous['freshness'] === 'fresh' ? -1 : 1)
                    : (($candidate['rank'] <=> $previous['rank'])
                        ?: strcmp($candidate['effective_on'], $previous['effective_on'])
                        ?: ($this->receiptInstant($candidate['known_at']) <=> $this->receiptInstant($previous['known_at']))
                        ?: strcmp($previous['revision_id'], $candidate['revision_id']));
                if ($order > 0) {
                    $this->fail();
                }
            }
            $previous = $candidate;
        }
        $selected = $selection['selected'];
        if ($selection['pin'] === null && $selected !== ($ranked[0] ?? null)) {
            $this->fail();
        }
        $expected = [];
        if (($selected['value'] ?? null) !== null) {
            foreach ($ranked as $candidate) {
                if ($candidate['revision_id'] !== $selected['revision_id']
                    && $candidate['rank'] === $selected['rank']
                    && $candidate['effective_on'] === $selected['effective_on']
                    && $candidate['value'] !== null
                    && bccomp($candidate['value'], $selected['value'], 18) !== 0) {
                    $expected[] = $candidate['revision_id'];
                }
            }
        }
        $actual = [];
        $acknowledgements = [];
        foreach ($selection['discrepancies'] as $conflict) {
            if (! is_array($conflict) || ($conflict['selected_revision_id'] ?? null) !== ($selected['revision_id'] ?? null)
                || ! is_string($conflict['other_revision_id'] ?? null)
                || ! array_key_exists('acknowledgement_id', $conflict)
                || ! is_bool($conflict['acknowledged'] ?? null)
                || $conflict['acknowledged'] !== ($conflict['acknowledgement_id'] !== null)) {
                $this->fail();
            }
            $ack = $conflict['acknowledgement_id'];
            if ($ack !== null) {
                if (! $this->canonicalUuid($ack) || isset($acknowledgements[$ack])) {
                    $this->fail();
                }
                $acknowledgements[$ack] = true;
            }
            $actual[] = $conflict['other_revision_id'];
        }
        if ($actual !== $expected) {
            $this->fail();
        }
    }

    private function receiptDate(mixed $value): DateTimeImmutable
    {
        if (! is_string($value)) {
            $this->fail();
        }
        try {
            return \App\Data\Reconciliation\DateRange::date($value);
        } catch (\InvalidArgumentException|\ValueError) {
            $this->fail();
        }
    }

    private function receiptInstant(mixed $value): DateTimeImmutable
    {
        // PostgreSQL timestamptz text and the receipt's canonical UTC instant.
        if (! is_string($value) || ! preg_match('/^([0-9]{4}-[0-9]{2}-[0-9]{2})[ T]([0-9]{2}):([0-9]{2}):([0-9]{2})(?:[.][0-9]{1,6})?(?:Z|[+-]([0-9]{2})(?::([0-9]{2}))?)$/D', $value, $parts)
            || (int) $parts[2] > 23 || (int) $parts[3] > 59 || (int) $parts[4] > 59
            || (int) ($parts[5] ?? 0) > 15 || (int) ($parts[6] ?? 0) > 59) {
            $this->fail();
        }
        $this->receiptDate($parts[1]);
        try {
            return new DateTimeImmutable($value);
        } catch (\Exception) {
            $this->fail();
        }
    }

    private function validateClock(array $candidate, DateTimeImmutable $asOf, DateTimeImmutable $known, int $maxAge): void
    {
        $effective = $this->receiptDate($candidate['effective_on'] ?? null);
        $recorded = $this->receiptInstant($candidate['known_at'] ?? null);
        $age = $effective->diff($asOf)->days;
        if ($effective > $asOf || $recorded > $known || ($candidate['age_days'] ?? null) !== $age
            || ($candidate['freshness'] ?? null) !== ($age <= $maxAge ? 'fresh' : 'stale')
            || ! array_key_exists('verified_at', $candidate) || $candidate['verified_at'] !== null) {
            $this->fail();
        }
    }

    private function canonicalUuid(mixed $value): bool
    {
        return is_string($value) && Str::isUuid($value) && $value === strtolower($value);
    }

    private function validateRevisionState(array $candidate, string $valueField): void
    {
        if (! is_int($candidate['version'] ?? null) || $candidate['version'] < 1 || $candidate['version'] > 2147483647
            || ! in_array($candidate['state'] ?? null, ['recorded', 'withdrawn'], true)
            || ($candidate['state'] === 'withdrawn' && ($candidate[$valueField] !== null || $candidate['version'] < 2))) {
            $this->fail();
        }
    }

    private function isDecimal(mixed $value): bool
    {
        return is_string($value) && preg_match('/^-?(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D', $value) === 1;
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
