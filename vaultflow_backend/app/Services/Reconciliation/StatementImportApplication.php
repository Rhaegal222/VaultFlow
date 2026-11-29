<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\StatementImportReceipt;
use App\Models\Asset;
use App\Models\DocumentExtraction;
use App\Models\DocumentReview;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentCorrectionValidator;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Stage confirmed P1 evidence, never transactions or ledger postings. */
final class StatementImportApplication
{
    public function import(User $owner, string $documentId, int $revision, string $assetId): StatementImportReceipt
    {
        if (! Str::isUuid($documentId) || ! Str::isUuid($assetId) || $revision < 1) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $documentId, $revision, $assetId): StatementImportReceipt {
            // Document -> owner -> asset: serialize revisions, same-owner imports and account changes.
            $document = FinancialDocument::query()->where('user_id', $owner->getKey())
                ->whereKey($documentId)->lockForUpdate()->firstOrFail();
            if (! in_array($document->type, ['bank_statement', 'broker_statement'], true)
                || $document->status !== 'validated' || $document->validation_status !== 'validated'
                || (int) $document->revision !== $revision) {
                $this->fail();
            }
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->lockForUpdate()->firstOrFail();

            $extraction = DocumentExtraction::query()->where('financial_document_id', $documentId)
                ->where('revision', $revision)->firstOrFail();
            $review = DocumentReview::query()->where('document_extraction_id', $extraction->id)
                ->where('decision', 'confirm')->first();
            $payload = $extraction->payload;
            if ($review === null || ($payload['type'] ?? null) !== $document->type
                || ! in_array($extraction->parser_id, ['bancoposta_delimited', 'trade_republic_delimited'], true)) {
                $this->fail();
            }
            // Revalidate all amounts, dates and provenance; use reviewed corrections, not raw fields.
            $resolved = (new DocumentCorrectionValidator())->validate($payload, $review->corrections ?? []);
            $statement = $resolved['statement'];
            if ($statement['currency'] !== 'EUR' || count($statement['movements']) > 10000) {
                $this->fail();
            }

            $digest = hash('sha256', json_encode($statement, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $imports = DB::table('statement_imports')->where('user_id', $owner->getKey());
            // A later extraction of the same source cannot silently rebind the account.
            if ((clone $imports)->where('financial_document_id', $documentId)->where('asset_id', '!=', $assetId)->exists()) {
                $this->fail();
            }
            $existing = (clone $imports)->where('document_extraction_id', $extraction->id)->first();
            if ($existing !== null) {
                if ($existing->asset_id !== $assetId || ! hash_equals($existing->payload_digest, $digest)) {
                    $this->fail();
                }

                $this->recordClosingBalance($existing->id, $extraction->id, $review->id, $statement['closingMinor']);

                return new StatementImportReceipt($existing->id, (int) $existing->row_count, $existing->status, true);
            }

            // Do not collapse rows based on date/amount/description. Overlap is reviewable evidence.
            $overlap = (clone $imports)->where('asset_id', $assetId)
                ->where('period_start', '<=', $statement['periodEnd'])
                ->where('period_end', '>=', $statement['periodStart'])->exists();
            $replacement = (clone $imports)->where('financial_document_id', $documentId)->exists();
            $status = ($overlap || $replacement) ? 'requires_review' : 'staged';
            $id = (string) Str::uuid();
            DB::table('statement_imports')->insert([
                'id' => $id,
                'user_id' => $owner->getKey(),
                'asset_id' => $assetId,
                'financial_document_id' => $documentId,
                'document_extraction_id' => $extraction->id,
                'payload_digest' => $digest,
                'currency' => $statement['currency'],
                'currency_scale' => 2,
                'period_start' => $statement['periodStart'],
                'period_end' => $statement['periodEnd'],
                'status' => $status,
                'row_count' => count($statement['movements']),
                'known_at' => now(),
            ]);
            foreach (array_chunk($statement['movements'], 200) as $chunk) {
                $rows = [];
                foreach ($chunk as $movement) {
                    $rows[] = [
                        'id' => (string) Str::uuid(),
                        'statement_import_id' => $id,
                        'source_page' => $movement['page'],
                        'source_row' => $movement['row'],
                        'booking_date' => $movement['bookingDate'],
                        'value_date' => $movement['valueDate'],
                        'amount_minor' => $movement['amountMinor'],
                        'encrypted_evidence' => Crypt::encryptString(json_encode($movement, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)),
                    ];
                }
                DB::table('statement_import_rows')->insert($rows);
            }

            $this->recordClosingBalance($id, $extraction->id, $review->id, $statement['closingMinor']);

            return new StatementImportReceipt($id, count($statement['movements']), $status, false);
        }, 3);
    }

    /** Called only after current document/review, owner, account and statement digest validation. */
    private function recordClosingBalance(string $importId, string $extractionId, string $reviewId, int $minor): void
    {
        $prior = DB::table('statement_balance_observations')->where('statement_import_id', $importId)->first();
        if ($prior !== null) {
            if ($prior->document_extraction_id !== $extractionId || $prior->document_review_id !== $reviewId
                || (int) $prior->closing_minor !== $minor) {
                $this->fail();
            }
            return;
        }

        DB::table('statement_balance_observations')->insert([
            'id' => (string) Str::uuid(), 'statement_import_id' => $importId,
            'document_extraction_id' => $extractionId, 'document_review_id' => $reviewId,
            'closing_minor' => $minor, 'known_at' => now()->format('Y-m-d H:i:s.uP'),
        ]);
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['statement' => 'A current confirmed statement and consistent account binding are required.']);
    }
}
