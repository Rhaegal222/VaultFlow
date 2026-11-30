<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Accounting\CaptureConfirmationCommand;
use App\Data\Accounting\CaptureConfirmationReceipt;
use App\Data\Accounting\ManualIngressDeclaration;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingReceipt;
use App\Data\Reconciliation\PostingRequest;
use App\Models\FinancialDocument;
use App\Services\AI\CaptureDraftReview;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\CurrentTransferDecision;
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

/** Internal journal and limited P2 posting authority; not a public API or legacy cutover. */
final class LedgerJournal
{
    private const CAPTURE_OPERATION_PREFIX = 'capture.v1:';

    public function __construct(private readonly LedgerDelta $math) {}

    public function post(User $owner, ManualLedgerCommand $command): PostingReceipt
    {
        $this->assertGenericOperationKey($command->operationKey);

        return $this->persist($owner, $command, $command->digest());
    }

    /**
     * Internal capture-specific command. No public route, arbitrary callback or
     * caller-provided journal key. The current review is checked even on replay.
     */
    public function confirmCapture(User $owner, #[\SensitiveParameter] string $bearer,
        CaptureConfirmationCommand $confirmation): CaptureConfirmationReceipt
    {
        return DB::transaction(function () use ($owner, $bearer, $confirmation): CaptureConfirmationReceipt {
            // P5 retains owner -> family -> token -> draft locks until this
            // transaction ends. Never acquire document/evidence locks here.
            $snapshot = app(CaptureDraftReview::class)->lockForConfirmation($owner, $bearer,
                $confirmation->draftId, $confirmation->revision, $confirmation->expectedDraftDigest, true);
            $ownerId = (int) $owner->getKey();
            $candidate = app(CapturePostingCandidate::class)->inspect($owner,
                $confirmation->draftId, $confirmation->revision, $snapshot['fields']);
            $fields = $candidate['fields'];
            $asset = Asset::query()->where('user_id', $ownerId)->whereKey($fields['asset_id'])
                ->lockForUpdate()->first();
            if ($asset === null) {
                $this->fail('Owned capture account required.');
            }
            $key = self::CAPTURE_OPERATION_PREFIX.hash('sha256', json_encode(
                [1, 'capture_posting_operation', $ownerId, $confirmation->draftId], JSON_THROW_ON_ERROR));
            $manual = new ManualLedgerCommand($key, LedgerOperation::from($fields['kind']), $fields['asset_id'],
                new MinorAmount((int) $fields['amount_minor'], $fields['currency'], $fields['scale']), $fields['booked_on']);
            $digest = hash('sha256', json_encode([1, 'capture_confirmation_journal', $ownerId,
                $confirmation->draftId, $confirmation->revision, $snapshot['payload_digest'],
                $candidate['candidate_digest'], $manual->digest()], JSON_THROW_ON_ERROR));

            $prior = DB::table('capture_confirmation_receipts')->where('user_id', $ownerId)
                ->where('draft_id', $confirmation->draftId)->first();
            $posting = DB::table('ledger_postings')->where('user_id', $ownerId)
                ->where('operation_key', $key)->first();
            if ($prior !== null || $posting !== null) {
                // Both records must match the exact current revision, digests
                // and canonical movement. Never adopt an unbound key.
                $delta = $manual->kind === LedgerOperation::Deposit ? $manual->amount->minor : -$manual->amount->minor;
                if ($prior === null || $posting === null || $prior->posting_id !== $posting->id
                    || (int) $prior->revision !== $confirmation->revision
                    || $prior->review_kind !== 'reviewed' || (int) $prior->contract_version !== 1
                    || $prior->operation_key !== $key
                    || ! hash_equals($prior->draft_digest, $snapshot['payload_digest'])
                    || ! hash_equals($prior->candidate_digest, $candidate['candidate_digest'])
                    || ! hash_equals($prior->journal_digest, $digest)
                    || ! hash_equals($posting->payload_digest, $digest)
                    || $posting->kind !== $manual->kind->value || $posting->asset_id !== $manual->assetId
                    || $posting->provenance !== 'manual_declared' || (int) $posting->contract_version !== 1
                    || (string) $posting->delta_minor !== (string) $delta
                    || $posting->currency !== $manual->amount->currency
                    || (int) $posting->currency_scale !== $manual->amount->scale
                    || $posting->booked_on !== $manual->bookedOn || $posting->effective_on !== $manual->bookedOn
                    || $posting->counter_asset_id !== null || $posting->counter_delta_minor !== null
                    || $posting->reconciliation_id !== null || $posting->canonical_movement_id !== null
                    || $posting->source_kind !== null || $posting->salary_decision_id !== null
                    || $posting->reversal_of !== null) {
                    $this->fail('Capture confirmation conflicts with historical receipt.');
                }

                return new CaptureConfirmationReceipt($confirmation->draftId, $confirmation->revision, $posting->id, true);
            }

            // Reuse canonical account, chronology, open-period and arithmetic
            // checks. Nested transaction is a savepoint; outer transaction owns
            // the receipt and deferred posting guard. No independent commit.
            $posted = $this->persist($owner, $manual, $digest);
            if ($posted->replayed) {
                $this->fail('Capture operation already has a posting without its exact receipt.');
            }
            DB::table('capture_confirmation_receipts')->insert([
                'user_id' => $ownerId, 'draft_id' => $confirmation->draftId,
                'revision' => $confirmation->revision, 'review_kind' => 'reviewed',
                'draft_digest' => $snapshot['payload_digest'], 'candidate_digest' => $candidate['candidate_digest'],
                'operation_key' => $key, 'journal_digest' => $digest, 'posting_id' => $posted->postingId,
                'confirmed_at' => now(), 'contract_version' => 1,
                'confirmation_session_id' => $snapshot['confirmation_session_id'],
                'confirmation_session_generation' => $snapshot['confirmation_session_generation'],
            ]);

            return new CaptureConfirmationReceipt($confirmation->draftId, $confirmation->revision, $posted->postingId, false);
        }, 3);
    }

    /**
     * Unbound private accounting composition for the future manual issuer.
     * The eventual caller MUST retain P5 authorization before acquiring any
     * account locks, inspect history under those locks, and recheck the same
     * current bearer immediately before invoking this method and before commit.
     * No public entry point, credential check, retry grant or authority here.
     * An exception must abort the owning outer transaction.
     */
    private function composeManualIngressWithinTransaction(User $owner, ManualIngressDeclaration $declaration): PostingReceipt
    {
        $history = app(ManualIngressHistory::class);
        $prior = $history->inspectLocked($owner, $declaration);
        if ($prior !== null) {
            return new PostingReceipt($prior, true);
        }

        $ownerId = (int) $owner->getKey();
        $keys = app(ManualIngressIdentity::class)->keys($ownerId, $declaration);
        $command = new ManualLedgerCommand($keys['operation_key'], $declaration->kind,
            $declaration->assetId, $declaration->amount, $declaration->bookedOn,
            $declaration->counterAssetId, $declaration->expectedCurrentMinor);
        $posted = $this->persistWithinTransaction($owner, $command, $keys['journal_digest']);
        if ($posted->replayed) {
            $this->fail('Manual ingress posting exists without its exact receipt.');
        }

        DB::table('manual_ingress_receipts')->insert([
            'user_id' => $ownerId, 'operation_id' => $declaration->operationId,
            'declaration_digest' => $declaration->declarationDigest,
            'operation_key' => $keys['operation_key'], 'journal_digest' => $keys['journal_digest'],
            'kind' => $declaration->kind->value, 'posting_id' => $posted->postingId,
            'contract_version' => 1,
        ]);
        if ($history->inspectLocked($owner, $declaration) !== $posted->postingId) {
            $this->fail('Manual ingress receipt does not match the canonical posting.');
        }

        return $posted;
    }

    private function persist(User $owner, ManualLedgerCommand $command, string $digest, ?string $reconciliationId = null, ?string $canonicalId = null, ?string $sourceKind = null, ?string $counterBookedOn = null, ?string $salaryDecisionId = null): PostingReceipt
    {
        return DB::transaction(fn (): PostingReceipt => $this->persistWithinTransaction($owner, $command, $digest,
            $reconciliationId, $canonicalId, $sourceKind, $counterBookedOn, $salaryDecisionId), 3);
    }

    /**
     * Private persistence core: the caller owns the transaction, rollback and
     * authorization. No savepoint, retry, commit or authorization here.
     * Existing callers still use persist(); future retained ingress must
     * independently enforce its stricter outer transaction and current bearer.
     */
    private function persistWithinTransaction(User $owner, ManualLedgerCommand $command, string $digest, ?string $reconciliationId = null, ?string $canonicalId = null, ?string $sourceKind = null, ?string $counterBookedOn = null, ?string $salaryDecisionId = null): PostingReceipt
    {
        if (DB::transactionLevel() < 1 || ! DB::connection()->getPdo()->inTransaction()) {
            throw new \LogicException('Ledger persistence requires an active caller transaction.');
        }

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
            if (! hash_equals($existing->payload_digest, $digest)) {
                $this->fail('Operation key already used with a different payload.');
            }

            return new PostingReceipt($existing->id, true);
        }
        if ($command->bookedOn > gmdate('Y-m-d') || ($counterBookedOn !== null && $counterBookedOn > gmdate('Y-m-d'))) {
            $this->fail('Future posting dates are not supported.');
        }
        $this->assertOpenBooking($ownerId, [$command->assetId], $command->bookedOn);
        if ($command->counterAssetId !== null) {
            $this->assertOpenBooking($ownerId, [$command->counterAssetId], $counterBookedOn ?? $command->bookedOn);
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
                $counter = $this->currentForWrite($ownerId, $command->counterAssetId, $amount, $counterBookedOn ?? $command->bookedOn);
                $legs = $this->math->transfer($command->assetId, $command->counterAssetId, $current, $counter, $amount);
                $delta = $legs['outflow'];
                $counterDelta = $legs['inflow']->minor;
            }
        }

        $id = (string) Str::uuid();
        DB::table('ledger_postings')->insert([
            'id' => $id, 'user_id' => $ownerId, 'operation_key' => $command->operationKey,
            'payload_digest' => $digest, 'kind' => $command->kind->value,
            'asset_id' => $command->assetId, 'delta_minor' => $delta->minor,
            'counter_asset_id' => $command->counterAssetId, 'counter_delta_minor' => $counterDelta,
            'currency' => $amount->currency, 'currency_scale' => $amount->scale,
            'booked_on' => $command->bookedOn, 'effective_on' => $command->bookedOn, 'counter_booked_on' => $counterBookedOn,
            'provenance' => $canonicalId !== null ? 'p2_standalone' : ($reconciliationId === null ? 'manual_declared' : 'p2_reconciled'), 'contract_version' => 1,
            'reconciliation_id' => $reconciliationId, 'canonical_movement_id' => $canonicalId, 'source_kind' => $sourceKind, 'salary_decision_id' => $salaryDecisionId,
        ]);

        return new PostingReceipt($id, false);
    }

    /** Internal preparation only: produces a version-bound command, not authorization or posting. */
    public function prepareReconciledTransfer(User $owner, string $movementId, string $operationKey): PostingRequest
    {
        $this->assertGenericOperationKey($operationKey);

        return DB::transaction(function () use ($owner, $movementId, $operationKey): PostingRequest {
            $basis = $this->reconciledBasis($owner, $movementId, $operationKey);

            return new PostingRequest((int) $owner->getKey(), $movementId, $basis['revision'], $operationKey, $basis['digest']);
        }, 3);
    }

    /** Prepare either a confirmed exact transfer or an explicitly typed standalone cash movement. */
    public function prepareStatementMovement(User $owner, string $movementId, string $operationKey): PostingRequest
    {
        $this->assertGenericOperationKey($operationKey);

        return DB::transaction(function () use ($owner, $movementId, $operationKey): PostingRequest {
            $basis = $this->reconciledBasis($owner, $movementId, $operationKey, true);

            return new PostingRequest((int) $owner->getKey(), $movementId, $basis['revision'], $operationKey, $basis['digest']);
        }, 3);
    }

    /** Revalidate every source before replay or new posting; no automatic ingestion. */
    public function postStatementMovement(PostingRequest $request): PostingReceipt
    {
        $this->assertGenericOperationKey($request->operationKey);

        return DB::transaction(function () use ($request): PostingReceipt {
            $owner = User::query()->findOrFail($request->ownerId);
            $basis = $this->reconciledBasis($owner, $request->stagedMovementId, $request->operationKey, true);
            if ($request->expectedRevisionId !== $basis['revision'] || ! hash_equals($basis['digest'], $request->payloadDigest)) {
                $this->fail('Posting evidence has changed or the command is invalid.');
            }
            $existing = DB::table('ledger_postings')->where('user_id', $request->ownerId)
                ->where($basis['pair'] === null ? 'canonical_movement_id' : 'reconciliation_id', $basis['pair'] ?? $request->stagedMovementId)->first();
            if ($existing !== null && ($existing->operation_key !== $request->operationKey
                || ! hash_equals($existing->payload_digest, $basis['digest']))) {
                $this->fail('Reconciliation already has a posting.');
            }
            $sources = $basis['sources'];
            foreach (array_chunk(array_keys($sources), 500) as $ids) {
                $used = DB::table('ledger_posting_sources')->whereIn('source_row_id', $ids)->get();
                foreach ($used as $row) {
                    if ($existing === null || $row->posting_id !== $existing->id
                        || $row->user_id != $request->ownerId
                        || $row->canonical_row_id !== $sources[$row->source_row_id]['canonical_row_id']
                        || $row->extraction_id !== $sources[$row->source_row_id]['extraction_id']) {
                        $this->fail('Evidence already used or changed.');
                    }
                }
            }
            $receipt = $this->persist($owner, $basis['command'], $basis['digest'], $basis['pair'],
                $basis['pair'] === null ? $request->stagedMovementId : null, $basis['source_kind'], $basis['counter_booked_on'], $basis['salary_decision_id']);
            if ($receipt->replayed) {
                if ($existing === null || DB::table('ledger_posting_sources')->where('posting_id', $receipt->postingId)->count() !== count($sources)) {
                    $this->fail('Posting source set requires review.');
                }

                return $receipt;
            }
            $rows = [];
            foreach ($sources as $id => $source) {
                $rows[] = $source + ['source_row_id' => $id, 'user_id' => $request->ownerId, 'posting_id' => $receipt->postingId];
            }
            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('ledger_posting_sources')->insert($chunk);
            }

            return $receipt;
        }, 3);
    }

    private function reconciledBasis(User $owner, string $movementId, string $operationKey, bool $allowStandalone = false): array
    {
        if (! Str::isUuid($movementId) || strtolower($movementId) !== $movementId) {
            $this->fail('A canonical movement identity is required.');
        }
        $ownerId = (int) $owner->getKey();
        $this->lockEvidenceScope($ownerId);
        $pair = DB::table('staged_transfer_reconciliations as t')
            ->join('staged_transfer_active_legs as a', 'a.reconciliation_id', '=', 't.id')
            ->where('t.user_id', $ownerId)->where('a.statement_import_row_id', $movementId)->value('t.id');
        $projection = (new CanonicalStatementMovements())->forOwner($owner);
        if ($projection['unresolved_import_ids'] !== []) {
            $this->fail('Unresolved statement evidence requires review.');
        }
        $decision = null;
        $sourceKind = null;
        $counterBookedOn = null;
        $salary = null;
        if ($pair === null) {
            if (! $allowStandalone || ! isset($projection['movements'][$movementId])) {
                $this->fail('A current canonical movement is required.');
            }
            $leg = $projection['movements'][$movementId];
            $salary = (new SalaryPostingBasis())->forMovement($owner, $leg);
            if ($salary === null) {
                $sourceKind = $this->standaloneKind($leg);
                $this->assertNoReconciliationHistory($ownerId, $leg['source_ids']);
            } else {
                $sourceKind = 'salary_receipt';
            }
            $legs = [$leg];
            $command = new ManualLedgerCommand($operationKey,
                $leg['amount_minor'] > 0 ? LedgerOperation::Deposit : LedgerOperation::Withdrawal,
                $leg['asset_id'], new MinorAmount(abs($leg['amount_minor']), $leg['currency'], $leg['currency_scale']), $leg['booking_date']);
        } else {
            $decision = (new CurrentTransferDecision())->forDecision($owner, $pair);
            if ($decision['current_status'] !== 'reconciled' || $decision['residual_minor'] !== 0
                || ! in_array($decision['historical_kind'], ['exact', 'reviewed_exact'], true)) {
                $this->fail('Transfer requires accounting review.');
            }
            $out = $projection['movements'][$decision['outflow_id']] ?? null;
            $in = $projection['movements'][$decision['inflow_id']] ?? null;
            if ($out === null || $in === null || $out['booking_date'] > $in['booking_date']) {
                $this->fail('Credit-before-debit or unresolved transfer requires review.');
            }
            $legs = [$out, $in];
            $counterBookedOn = $out['booking_date'] === $in['booking_date'] ? null : $in['booking_date'];
            $command = new ManualLedgerCommand($operationKey, LedgerOperation::Transfer, $out['asset_id'],
                new MinorAmount(-$out['amount_minor'], $out['currency'], $out['currency_scale']), $out['booking_date'], $in['asset_id']);
        }

        // Recheck every previously booked source for current identity. A corrected or
        // withdrawn revision must enter review rather than silently posting again.
        $prior = DB::table('ledger_posting_sources as s')->where('s.user_id', $ownerId)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('ledger_postings as c')
                ->whereColumn('c.reversal_of', 's.posting_id')->where('c.provenance', 'p2_correction'))
            ->orderBy('s.source_row_id')->limit(10001)->get(['s.*']);
        if ($prior->count() > 10000) {
            $this->fail('Posted evidence review scope exceeds the supported bound.');
        }
        foreach ($prior as $row) {
            $canonical = $projection['movements'][$row->canonical_row_id] ?? null;
            if ($canonical === null || ! in_array($row->source_row_id, $canonical['source_ids'], true)) {
                $this->fail('Previously posted evidence requires review.');
            }
        }
        if (DB::table('ledger_postings as p')->join('staged_transfer_reversals as r', 'r.reconciliation_id', '=', 'p.reconciliation_id')
            ->where('p.user_id', $ownerId)->whereNotExists(fn ($q) => $q->selectRaw('1')->from('ledger_postings as c')
                ->whereColumn('c.reversal_of', 'p.id')->where('c.provenance', 'p2_correction'))->exists()) {
            $this->fail('Previously posted reconciliation has been reversed and requires accounting review.');
        }

        $sources = [];
        foreach ($legs as $leg) {
            foreach (array_chunk($leg['source_ids'], 500) as $ids) {
                $rows = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
                    ->where('i.user_id', $ownerId)->whereIn('r.id', $ids)->get(['r.id', 'i.document_extraction_id']);
                if ($rows->count() !== count($ids)) {
                    $this->fail('Source identity changed.');
                }
                foreach ($rows as $row) {
                    if (isset($sources[$row->id])) {
                        $this->fail('Duplicate source identity.');
                    }
                    $sources[$row->id] = ['canonical_row_id' => $leg['id'], 'extraction_id' => $row->document_extraction_id];
                }
            }
        }
        ksort($sources, SORT_STRING);
        $revision = $sources[$movementId]['extraction_id'];
        // Preserve the existing exact-pair digest contract; standalone gets a distinct domain.
        $payload = $pair === null
            ? [1, 'p2_standalone', $ownerId, $movementId, $revision, $sourceKind, $command->digest(), $sources]
            : [1, 'p2_reconciled', $ownerId, $movementId, $revision, $pair, $decision['policy_version'],
                $decision['transfer_window_id'], $command->digest(), $sources];
        if ($salary !== null) {
            $payload[] = $salary;
        }
        if ($counterBookedOn !== null) {
            $payload[] = ['counter_booked_on' => $counterBookedOn];
        }
        $digest = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        return ['revision' => $revision, 'digest' => $digest, 'pair' => $pair, 'command' => $command,
            'sources' => $sources, 'source_kind' => $sourceKind, 'counter_booked_on' => $counterBookedOn, 'salary_decision_id' => $salary['decision_id'] ?? null];
    }

    private function lockEvidenceScope(int $ownerId): void
    {
        $bank = DB::table('statement_imports')->where('user_id', $ownerId)->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $ownerId)->select('financial_document_id');
        $scope = DB::query()->fromSub($bank->union($payroll), 'sources')->orderBy('financial_document_id');
        $docs = (clone $scope)->limit(10001)->pluck('financial_document_id')->all();
        if (count($docs) > 10000) {
            $this->fail('Evidence scope exceeds the supported bound.');
        }
        // Match P2's lock ordering; all locks remain held through the outer transaction.
        $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
            ->orderBy('id')->lockForUpdate()->pluck('id')->all();
        User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
        if ($locked !== $docs || $docs !== (clone $scope)->limit(10001)->pluck('financial_document_id')->all()) {
            $this->fail('Evidence scope changed.');
        }
    }

    /** The source kind is explicit and must agree across all reviewed aliases. No inference from sign or description. */
    private function standaloneKind(array $leg): string
    {
        $kind = null;
        foreach ($leg['source_evidence'] as $ciphertext) {
            $evidence = json_decode(Crypt::decryptString($ciphertext), true, 512, JSON_THROW_ON_ERROR);
            $value = $evidence['kind'] ?? null;
            if (! in_array($value, ['card_payment', 'tax', 'refund'], true) || ($kind !== null && $kind !== $value)
                || ($value === 'refund' ? $leg['amount_minor'] <= 0 : $leg['amount_minor'] >= 0)) {
                $this->fail('Standalone cash movement requires consistent explicit evidence.');
            }
            $kind = $value;
        }
        if ($kind === null) {
            $this->fail('Standalone evidence is missing.');
        }

        return $kind;
    }

    private function assertNoReconciliationHistory(int $ownerId, array $sourceIds): void
    {
        foreach (array_chunk($sourceIds, 500) as $ids) {
            if (DB::table('p2_active_movement_reservations')->whereIn('movement_id', $ids)->exists()
                || DB::table('staged_transfer_reconciliations')->where('user_id', $ownerId)
                    ->where(fn ($query) => $query->whereIn('outflow_row_id', $ids)->orWhereIn('inflow_row_id', $ids))->exists()
                || DB::table('salary_receipt_allocations')->whereIn('movement_id', $ids)->exists()) {
                $this->fail('Movement has reconciliation history requiring review.');
            }
        }
    }

    /** Append the exact inverse of a non-opening manual posting, never mutate history. */
    public function reverse(User $owner, string $postingId, string $operationKey, string $bookedOn, string $reason): PostingReceipt
    {
        return $this->reversePosting($owner, $postingId, $operationKey, $bookedOn, $reason, false);
    }

    /** Explicit internal correction command; never an automatic response to document changes. */
    public function reverseInvalidated(User $owner, string $postingId, string $operationKey, string $bookedOn, string $reason): PostingReceipt
    {
        return $this->reversePosting($owner, $postingId, $operationKey, $bookedOn, $reason, true);
    }

    /** Current hard invalidation status, not a general reconciliation or coverage certificate. */
    public function correctionStatus(User $owner, string $postingId): array
    {
        if (! Str::isUuid($postingId)) {
            $this->fail('Invalid posting identity.');
        }

        return DB::transaction(function () use ($owner, $postingId): array {
            $ownerId = (int) $owner->getKey();
            $this->lockEvidenceScope($ownerId);
            $original = DB::table('ledger_postings')->where('user_id', $ownerId)->where('id', $postingId)->first();
            if ($original === null) {
                throw new ModelNotFoundException();
            }
            $correction = DB::table('ledger_postings')->where('user_id', $ownerId)->where('reversal_of', $postingId)
                ->where('provenance', 'p2_correction')->first();
            if ($correction !== null) {
                return ['status' => 'corrected', 'correction_id' => $correction->id, 'basis' => $correction->correction_basis];
            }
            $basis = $this->invalidationBasis($original);
            // Revoking salary allocation changes economic evidence, not necessarily the bank credit.
            // Do not infer a cash reversal from a classification-only change.
            if ($basis === null && $original->source_kind === 'salary_receipt'
                && ! (new SalaryPostingBasis())->matches($owner, $original)) {
                return ['status' => 'requires_classification_review', 'correction_id' => null, 'basis' => null];
            }

            return ['status' => $basis === null ? 'not_proven_invalidated' : 'requires_correction',
                'correction_id' => null, 'basis' => $basis['correction_basis'] ?? null];
        }, 3);
    }

    private function invalidationBasis(object $original): ?array
    {
        if (! in_array($original->provenance, ['p2_reconciled', 'p2_standalone'], true)) {
            return null;
        }
        if ($original->reconciliation_id !== null) {
            $reversal = DB::table('staged_transfer_reversals')->where('reconciliation_id', $original->reconciliation_id)->value('id');
            if ($reversal !== null) {
                return ['correction_basis' => 'transfer_reversed', 'correction_reversal_id' => $reversal];
            }
        }
        $source = DB::table('ledger_invalidated_sources')->where('user_id', $original->user_id)
            ->where('posting_id', $original->id)->orderBy('source_row_id')->first();
        if ($source !== null) {
            return ['correction_basis' => 'source_invalidated', 'correction_source_id' => $source->source_row_id,
                'correction_document_revision' => (int) $source->observed_revision];
        }

        return null;
    }

    private function reversePosting(User $owner, string $postingId, string $operationKey, string $bookedOn, string $reason, bool $invalidated): PostingReceipt
    {
        $this->assertGenericOperationKey($operationKey);

        DateRange::date($bookedOn);
        $reason = trim($reason);
        if (! Str::isUuid($postingId) || strtolower($postingId) !== $postingId
            || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || $reason === '' || strlen($reason) > 1024) {
            $this->fail('Invalid reversal command.');
        }
        $digest = hash('sha256', json_encode([1, $invalidated ? 'p2_correction' : 'reversal', $postingId, $bookedOn, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $postingId, $operationKey, $bookedOn, $reason, $digest, $invalidated): PostingReceipt {
            $ownerId = (int) $owner->getKey();
            if ($invalidated) {
                $this->lockEvidenceScope($ownerId);
            } else {
                User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            }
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
            $basis = $invalidated ? $this->invalidationBasis($original) : null;
            if (($invalidated ? $basis === null : $original->provenance !== 'manual_declared')
                || in_array($original->kind, ['opening', 'reversal'], true)
                || $bookedOn < ($original->counter_booked_on ?? $original->booked_on) || $bookedOn > gmdate('Y-m-d')
                || DB::table('ledger_postings')->where('user_id', $ownerId)->where('reversal_of', $postingId)->exists()) {
                $this->fail('Posting cannot be reversed under the current journal contract.');
            }
            $this->assertOpenBooking($ownerId, $ids, $bookedOn);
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
                'provenance' => $invalidated ? 'p2_correction' : 'manual_declared', 'contract_version' => 1,
                'counter_effective_on' => $original->counter_booked_on,
                'reversal_of' => $postingId, 'encrypted_reason' => Crypt::encryptString($reason),
            ] + ($basis ?? []));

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

    /**
     * Derived outstanding cash, not an asset or an independent posting.
     * Only confirmed pairs known at the requested cutoff are included.
     * Never add this to available cash; include once in same-denomination net worth.
     */
    public function cashInTransit(User $owner, string $bookedThrough, string $currency, int $scale, ?DateTimeImmutable $knownThrough = null): MinorAmount
    {
        DateRange::date($bookedThrough);
        $denomination = new MinorAmount(0, $currency, $scale);

        return DB::transaction(function () use ($owner, $bookedThrough, $denomination, $knownThrough): MinorAmount {
            $ownerId = (int) $owner->getKey();
            User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
            $query = DB::table('ledger_postings')->where('user_id', $ownerId)
                ->where('provenance', 'p2_reconciled')->where('currency', $denomination->currency)
                ->where('currency_scale', $denomination->scale)
                ->where('booked_on', '<=', $bookedThrough)->where('counter_booked_on', '>', $bookedThrough);
            if ($knownThrough !== null) {
                $query->where('recorded_at', '<=', $knownThrough->format('Y-m-d H:i:s.uP'));
            }
            $total = (string) $query->selectRaw('COALESCE(SUM(counter_delta_minor), 0)::text AS total')->first()->total;
            if (bccomp($total, (string) PHP_INT_MAX, 0) > 0) {
                throw new OverflowException('Cash in transit exceeds the supported minor-unit range.');
            }

            return new MinorAmount((int) $total, $denomination->currency, $denomination->scale);
        }, 3);
    }

    /** Called under the same owner lock as period closure; replay is checked first. */
    private function assertOpenBooking(int $ownerId, array $assetIds, string $bookedOn): void
    {
        $month = substr($bookedOn, 0, 7).'-01';
        if (DB::table('ledger_period_closures')->where('user_id', $ownerId)
            ->whereIn('asset_id', $assetIds)->where('month_start', '>=', $month)->exists()) {
            $this->fail('Journal period is closed.');
        }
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

    /** Reserved for a future typed, receipt-bound capture confirmation, never generic replay. */
    private function assertGenericOperationKey(string $operationKey): void
    {
        if (str_starts_with($operationKey, self::CAPTURE_OPERATION_PREFIX)) {
            $this->fail('Reserved capture operation key requires the dedicated confirmation contract.');
        }
        if (str_starts_with($operationKey, 'manual.v1:')) {
            $this->fail('Reserved manual operation key requires the dedicated ingress contract.');
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['ledger' => $message]);
    }
}
