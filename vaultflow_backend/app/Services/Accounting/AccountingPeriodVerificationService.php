<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentCorrectionValidator;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\CurrentTransferDecision;
use App\Services\Reconciliation\ReviewedStatementBalances;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Limited, explicit verification against a single complete reviewed monthly cash statement.
 * The receipt is historical; it does not assert independent account binding or perpetual source validity.
 */
final class AccountingPeriodVerificationService
{
    public function __construct(private readonly AccountingPeriodService $periods) {}

    /** Atomic close + verification. An existing journal-only close can instead be attested explicitly. */
    public function closeVerifiedMonth(User $owner, string $assetId, string $month, string $operationKey, string $reason): array
    {
        $reason = trim($reason);
        $range = $this->range($month);
        if (! Str::isUuid($assetId) || ! preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $operationKey)
            || $reason === '' || strlen($reason) > 1024) {
            $this->fail('Invalid verification command.');
        }
        $digest = hash('sha256', json_encode([1, $assetId, $month, $reason], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($owner, $assetId, $month, $operationKey, $reason, $range, $digest): array {
            $ownerId = (int) $owner->getKey();
            $this->lockScope($ownerId, $assetId);
            $prior = DB::table('ledger_period_verifications')->where('user_id', $ownerId)->where('operation_key', $operationKey)->first();
            if ($prior !== null && ! hash_equals($prior->command_digest, $digest)) {
                $this->fail('Verification key already used with a different payload.');
            }
            $closure = $this->periods->snapshot($owner, $assetId, $month)
                ?? $this->periods->closeJournalMonth($owner, $assetId, $month, $operationKey, $reason);
            $manifest = $this->evidence($owner, $assetId, $range, $closure);
            $encoded = json_encode($manifest, JSON_THROW_ON_ERROR);
            $evidenceDigest = hash('sha256', $encoded);
            if ($prior !== null) {
                if ($prior->closure_id !== $closure['id'] || ! hash_equals($prior->evidence_digest, $evidenceDigest)) {
                    $this->fail('Verified evidence has changed; historical receipt remains immutable.');
                }

                return $this->result($prior, true);
            }
            if (DB::table('ledger_period_verifications')->where('closure_id', $closure['id'])->exists()) {
                $this->fail('Period already has an immutable verification.');
            }
            $id = (string) Str::uuid();
            DB::table('ledger_period_verifications')->insert([
                'id' => $id, 'user_id' => $ownerId, 'closure_id' => $closure['id'],
                'import_id' => $manifest['import_id'], 'extraction_id' => $manifest['extraction_id'],
                'review_id' => $manifest['review_id'], 'observation_id' => $manifest['observation_id'],
                'operation_key' => $operationKey, 'command_digest' => $digest, 'evidence_digest' => $evidenceDigest,
                'evidence_manifest' => $encoded, 'encrypted_reason' => Crypt::encryptString($reason),
            ]);

            return $this->result(DB::table('ledger_period_verifications')->where('id', $id)->first(), false);
        }, 3);
    }

    /** Historical verification as recorded, never a current certification. */
    public function snapshot(User $owner, string $assetId, string $month): ?array
    {
        $this->range($month);
        $closure = $this->periods->snapshot($owner, $assetId, $month);
        if ($closure === null) {
            return null;
        }
        $row = DB::table('ledger_period_verifications')->where('user_id', $owner->getKey())
            ->where('closure_id', $closure['id'])->first();

        return $row === null ? null : $this->result($row, false);
    }

    /** Read-only revalidation of the immutable attestation; never creates a closure. */
    public function currentVerification(User $owner, string $assetId, string $month): ?array
    {
        $range = $this->range($month);

        return DB::transaction(function () use ($owner, $assetId, $month, $range): ?array {
            $this->lockScope((int) $owner->getKey(), $assetId);
            $receipt = $this->snapshot($owner, $assetId, $month);
            if ($receipt === null) {
                return null;
            }
            $closure = $this->periods->snapshot($owner, $assetId, $month);
            try {
                $manifest = $this->evidence($owner, $assetId, $range, $closure);
                $matches = hash_equals($receipt['evidence_digest'], hash('sha256', json_encode($manifest, JSON_THROW_ON_ERROR)));
            } catch (ValidationException) {
                $matches = false;
            }
            $receipt['current_validity'] = $matches ? 'current' : 'review_required';

            return $receipt;
        }, 3);
    }

    private function evidence(User $owner, string $assetId, DateRange $range, array $closure): array
    {
        $ownerId = (int) $owner->getKey();
        $projection = (new CanonicalStatementMovements())->forOwner($owner);
        $coverage = (new CurrentStatementCoverage())->fromProjection($projection, $assetId, $range);
        if ($coverage['resolved_evidence']['status'] !== 'complete' || $coverage['review_required']['status'] !== 'unobserved') {
            $this->fail('Complete resolved statement coverage is required.');
        }
        $imports = array_filter($projection['imports'], fn (array $i) => $i['asset_id'] === $assetId
            && $i['period_start'] <= $range->end && $i['period_end'] >= $range->start);
        if (count($imports) !== 1) {
            $this->fail('Initial verification supports one exact-month statement without overlap.');
        }
        $importId = array_key_first($imports);
        $import = $imports[$importId];
        if ($import['status'] !== 'staged' || $import['period_start'] !== $range->start || $import['period_end'] !== $range->end) {
            $this->fail('Exact calendar month statement required.');
        }
        $observation = array_values(array_filter((new ReviewedStatementBalances())->currentCandidates($owner, $assetId, $range->end),
            fn (array $b) => $b['statement_import_id'] === $importId && $b['effective_on'] === $range->end));
        if (count($observation) !== 1) {
            $this->fail('An exact reviewed closing balance is required.');
        }
        $observation = $observation[0];
        $extraction = DocumentExtraction::query()->findOrFail($observation['document_extraction_id']);
        $review = DocumentReview::query()->findOrFail($observation['document_review_id']);
        $statement = (new DocumentCorrectionValidator())->validate($extraction->payload, $review->corrections ?? [])['statement'];
        $importDigest = DB::table('statement_imports')->where('id', $importId)->value('payload_digest');
        if (! hash_equals($importDigest, hash('sha256', json_encode($statement, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)))
            || $statement['periodStart'] !== $range->start || $statement['periodEnd'] !== $range->end
            || $statement['currency'] !== $closure['currency'] || $observation['currency'] !== $closure['currency']
            || $observation['currency_scale'] !== $closure['scale']
            || $statement['openingMinor'] !== $closure['opening_minor']
            || $statement['closingMinor'] !== $closure['closing_minor']
            || $observation['amount_minor'] !== $closure['closing_minor']) {
            $this->fail('Document and journal balances or denomination disagree.');
        }
        $movements = array_filter($projection['movements'], fn (array $m) => $m['asset_id'] === $assetId
            && $m['booking_date'] >= $range->start && $m['booking_date'] <= $range->end);
        $entries = DB::table('ledger_entries as e')->join('ledger_postings as p', 'p.id', '=', 'e.posting_id')
            ->where('e.user_id', $ownerId)->where('e.asset_id', $assetId)
            ->whereBetween('e.booked_on', [$range->start, $range->end])->where('e.kind', '<>', 'opening')
            ->orderBy('e.posting_id')->limit(10001)->get(['e.*', 'p.provenance', 'p.reconciliation_id', 'p.source_kind', 'p.canonical_movement_id', 'p.operation_key', 'p.payload_digest']);
        if ($entries->count() > 10000 || $entries->count() !== count($movements)
            || count($movements) !== count($statement['movements']) || $entries->count() !== $closure['entry_count']) {
            $this->fail('Document and journal movement counts disagree.');
        }
        $matched = [];
        foreach ($entries as $entry) {
            if (! in_array($entry->provenance, ['p2_reconciled', 'p2_standalone'], true)
                || DB::table('ledger_postings')->where('reversal_of', $entry->posting_id)->exists()) {
                $this->fail('Unlinked or corrected journal entry requires review.');
            }
            if ($entry->reconciliation_id !== null
                && (new CurrentTransferDecision())->forDecision($owner, $entry->reconciliation_id)['current_status'] !== 'reconciled') {
                $this->fail('Transfer evidence is no longer reconciled.');
            }
            if ($entry->source_kind === 'salary_receipt' && ! (new SalaryPostingBasis())->matches($owner, $entry)) {
                $this->fail('Salary receipt basis requires review.');
            }
            $links = DB::table('ledger_posting_sources')->where('user_id', $ownerId)
                ->where('posting_id', $entry->posting_id)->orderBy('source_row_id')->limit(10001)->get();
            if ($links->count() > 10000) {
                $this->fail('Source scope exceeds supported limit.');
            }
            $own = [];
            foreach ($links as $link) {
                $canonical = $projection['movements'][$link->canonical_row_id] ?? null;
                if ($canonical === null || ! in_array($link->source_row_id, $canonical['source_ids'], true)) {
                    $this->fail('A posted source is no longer current.');
                }
                if ($canonical['asset_id'] === $assetId) {
                    $own[] = $link;
                }
            }
            if (count($own) !== 1) {
                $this->fail('Initial verification requires one canonical source per account entry.');
            }
            $link = $own[0];
            $m = $movements[$link->canonical_row_id] ?? null;
            if ($m === null || isset($matched[$link->canonical_row_id]) || $link->source_row_id !== $link->canonical_row_id
                || $link->extraction_id !== $extraction->id || $m['source_ids'] !== [$link->canonical_row_id]
                || $m['booking_date'] !== $entry->booked_on || $m['amount_minor'] !== (int) $entry->delta_minor
                || $m['currency'] !== $entry->currency || $m['currency_scale'] !== (int) $entry->currency_scale) {
                $this->fail('Canonical movement does not match the journal entry.');
            }
            $matched[$link->canonical_row_id] = $entry->posting_id;
        }
        ksort($matched, SORT_STRING);

        return ['version' => 1, 'basis' => 'single_reviewed_monthly_statement', 'closure_id' => $closure['id'],
            'import_id' => $importId, 'extraction_id' => $extraction->id, 'review_id' => $review->id,
            'observation_id' => $observation['id'], 'import_digest' => $importDigest,
            'opening_minor' => $closure['opening_minor'], 'closing_minor' => $closure['closing_minor'],
            'currency' => $closure['currency'], 'scale' => $closure['scale'], 'movement_postings' => $matched];
    }

    private function lockScope(int $ownerId, string $assetId): void
    {
        $bank = DB::table('statement_imports')->where('user_id', $ownerId)->select('financial_document_id');
        $payroll = DB::table('salary_payroll_links')->where('user_id', $ownerId)->select('financial_document_id');
        $scope = DB::query()->fromSub($bank->union($payroll), 'sources')->orderBy('financial_document_id');
        $docs = (clone $scope)->limit(10001)->pluck('financial_document_id')->all();
        if (count($docs) > 10000) {
            $this->fail('Evidence scope exceeds supported limit.');
        }
        $locked = FinancialDocument::query()->where('user_id', $ownerId)->whereIn('id', $docs)
            ->orderBy('id')->lockForUpdate()->pluck('id')->all();
        User::query()->whereKey($ownerId)->lockForUpdate()->firstOrFail();
        if ($docs !== $locked || $docs !== (clone $scope)->limit(10001)->pluck('financial_document_id')->all()) {
            $this->fail('Evidence scope changed.');
        }
        // Transfer revalidation may reference another account; owner lock serializes all posting/closure.
        Asset::query()->where('user_id', $ownerId)->whereKey($assetId)->lockForUpdate()->firstOrFail();
    }

    private function range(string $month): DateRange
    {
        if (! preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/D', $month) || str_starts_with($month, '0000')) {
            $this->fail('Invalid calendar month.');
        }
        $start = $month.'-01';

        return new DateRange($start, DateRange::date($start)->modify('last day of this month')->format('Y-m-d'));
    }

    private function result(object $row, bool $replayed): array
    {
        return ['id' => $row->id, 'closure_id' => $row->closure_id,
            'basis' => 'single_reviewed_monthly_statement', 'coverage' => 'complete_at_verification',
            'account_binding' => 'owner_declared', 'current_validity' => 'not_asserted',
            'recorded_at' => $row->recorded_at, 'evidence_digest' => $row->evidence_digest,
            'evidence' => json_decode($row->evidence_manifest, true, 512, JSON_THROW_ON_ERROR), 'replayed' => $replayed];
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['period' => $message]);
    }
}
