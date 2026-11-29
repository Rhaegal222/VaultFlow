<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentCorrectionValidator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Explicit reviewed association; not proof of employment identity or bank settlement. */
final class ReviewedSalaryPayrollLink
{
    public function link(User $owner, string $obligationId, string $documentId, int $revision,
        int $expectedVersion, string $declaredCurrency, string $reason): array
    {
        if (! Str::isUuid($obligationId) || ! Str::isUuid($documentId) || $revision < 1
            || $expectedVersion < 0 || $expectedVersion >= 2147483647 || $declaredCurrency !== 'EUR'
            || trim($reason) === '' || mb_strlen($reason) > 1000) {
            $this->fail();
        }
        $obligationId = strtolower($obligationId);
        $documentId = strtolower($documentId);
        $reason = trim($reason);

        return DB::transaction(function () use ($owner, $obligationId, $documentId, $revision, $expectedVersion, $declaredCurrency, $reason): array {
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($documentId)->lockForUpdate()->firstOrFail();
            if ($document->type !== 'payslip' || $document->status !== 'validated' || $document->validation_status !== 'validated'
                || (int) $document->revision !== $revision) {
                $this->fail();
            }
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $obligation = DB::table('salary_obligations')->where('user_id', $owner->getKey())->where('id', $obligationId)->first();
            if ($obligation === null) {
                $this->fail();
            }
            $extraction = DocumentExtraction::query()->where('financial_document_id', $documentId)->where('revision', $revision)->firstOrFail();
            $review = DocumentReview::query()->where('document_extraction_id', $extraction->id)->where('decision', 'confirm')->first();
            if ($review === null || $extraction->parser_id !== 'payslip_it_labelled' || ($extraction->payload['type'] ?? null) !== 'payslip') {
                $this->fail();
            }
            $fields = (new DocumentCorrectionValidator())->validate($extraction->payload, $review->corrections ?? []);
            if ($fields['period'].'-01' !== $obligation->competence_month || $fields['payment_kind'] !== $obligation->payment_kind) {
                $this->fail();
            }
            $payload = json_encode(['reason' => $reason, 'employer_label' => $fields['employer'], 'net_minor' => $fields['net_minor'],
                'declared_currency' => $declaredCurrency, 'extraction_id' => $extraction->id], JSON_THROW_ON_ERROR);
            $digest = hash('sha256', $payload);
            $links = DB::table('salary_payroll_links')->where('user_id', $owner->getKey());
            if ((clone $links)->where('financial_document_id', $documentId)->where('obligation_id', '!=', $obligationId)->exists()) {
                $this->fail();
            }
            $version = $expectedVersion + 1;
            $prior = (clone $links)->where('document_extraction_id', $extraction->id)->first();
            if ($prior !== null) {
                if ($prior->obligation_id !== $obligationId || (int) $prior->version !== $version || ! hash_equals($prior->payload_digest, $digest)) {
                    $this->fail();
                }
                return ['id' => $prior->id, 'version' => $version, 'replayed' => true];
            }
            if ((int) (clone $links)->where('obligation_id', $obligationId)->max('version') !== $expectedVersion) {
                $this->fail();
            }
            $id = (string) Str::uuid();
            DB::table('salary_payroll_links')->insert([
                'id' => $id, 'user_id' => $owner->getKey(), 'obligation_id' => $obligationId,
                'financial_document_id' => $documentId, 'document_extraction_id' => $extraction->id,
                'version' => $version, 'net_minor' => $fields['net_minor'], 'declared_currency' => $declaredCurrency,
                'linked_at' => now(), 'payload_digest' => $digest, 'encrypted_review' => Crypt::encryptString($payload),
            ]);
            return ['id' => $id, 'version' => $version, 'replayed' => false];
        }, 3);
    }

    /** Latest association only; stale latest source is unavailable, not an earlier fallback. */
    public function current(User $owner, string $obligationId): ?array
    {
        if (! Str::isUuid($obligationId) || ! DB::table('salary_obligations')->where('user_id', $owner->getKey())->where('id', $obligationId)->exists()) {
            $this->fail();
        }
        $latest = DB::table('salary_payroll_links')->where('user_id', $owner->getKey())->where('obligation_id', $obligationId)
            ->orderByDesc('version')->limit(1);
        $row = DB::query()->fromSub($latest, 'l')
            ->join('financial_documents as d', 'd.id', '=', 'l.financial_document_id')
            ->join('document_extractions as e', 'e.id', '=', 'l.document_extraction_id')
            ->join('document_reviews as r', 'r.document_extraction_id', '=', 'e.id')
            ->where('d.user_id', $owner->getKey())->whereColumn('e.financial_document_id', 'd.id')
            ->whereColumn('e.revision', 'd.revision')->where('d.status', 'validated')->where('d.validation_status', 'validated')
            ->where('r.decision', 'confirm')->first(['l.id', 'l.version', 'l.document_extraction_id', 'l.net_minor', 'l.declared_currency', 'l.linked_at']);
        return $row === null ? null : [
            'id' => $row->id, 'version' => (int) $row->version, 'document_extraction_id' => $row->document_extraction_id,
            'net_minor' => (int) $row->net_minor, 'currency' => $row->declared_currency, 'currency_scale' => 2,
            'identity_basis' => 'owner_declared', 'currency_basis' => 'owner_declared', 'linked_at' => $row->linked_at,
        ];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['payroll' => 'A current confirmed owned payroll revision and consistent obligation link are required.']);
    }
}
