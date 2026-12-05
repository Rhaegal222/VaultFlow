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
use Illuminate\Validation\ValidationException;

/**
 * Diagnostic document pins for D29-C. No affirmative source item or reviewer
 * authority exists on the current producer contract. Never issues a receipt.
 */
final class StatementNonPostingSourcePinsV1
{
    /** Enter before owner/asset locks; retain the existing verified document union. */
    public function inspect(User $owner, string $importId, string $extractionId, string $graphFingerprint): array
    {
        return (new StatementRevisionReview())->withVerifiedConsumptionScope(
            $owner, $importId, $extractionId, $graphFingerprint,
            fn (array $scope): array => $this->readLocked($owner, $scope)
        );
    }

    private function readLocked(User $owner, array $scope): array
    {
        $ownerId = (int) $owner->getKey();
        $import = DB::table('statement_imports')->where('user_id', $ownerId)
            ->where('id', $scope['current_import_id'])->where('asset_id', $scope['asset_id'])
            ->where('document_extraction_id', $scope['current_extraction_id'])->first();
        if ($import === null) {
            $this->fail();
        }
        $document = FinancialDocument::query()->where('user_id', $ownerId)
            ->whereKey($import->financial_document_id)->first();
        $extraction = DocumentExtraction::query()->where('financial_document_id', $import->financial_document_id)
            ->whereKey($import->document_extraction_id)->first();
        $review = DocumentReview::query()->where('document_extraction_id', $import->document_extraction_id)
            ->where('decision', 'confirm')->first();
        $revisionReview = DB::table('statement_revision_reviews')->where('user_id', $ownerId)
            ->where('id', $scope['review_id'])->where('current_import_id', $import->id)->first();
        if ($document === null || $extraction === null || $review === null || $revisionReview === null
            || $document->status !== 'validated' || $document->validation_status !== 'validated'
            || (int) $document->revision !== $scope['current_revision']
            || $extraction->revision !== $scope['current_revision']) {
            $this->fail();
        }
        // Verify retained original upload bytes, not the encrypted representation.
        $bytes = base64_decode($document->encrypted_content, true);
        if ($bytes === false || strlen($bytes) !== $document->size_bytes
            || strlen($bytes) < 1 || strlen($bytes) > 5 * 1024 * 1024
            || ! hash_equals($document->content_hash, hash('sha256', $bytes))) {
            $this->fail();
        }
        $payload = $extraction->payload;
        if (! is_array($payload) || ($payload['type'] ?? null) !== $document->type
            || ! in_array($extraction->parser_id, ['bancoposta_delimited', 'trade_republic_delimited'], true)) {
            $this->fail();
        }
        $corrections = $review->corrections;
        $resolved = (new DocumentCorrectionValidator())->validate($payload, $corrections ?? []);
        // Preserve the existing import and revision-review digest algorithms.
        $statement = $resolved['statement'];
        $importDigest = hash('sha256', json_encode($statement, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
        $revisionReviewPlain = Crypt::decryptString($revisionReview->encrypted_evidence);
        if (! hash_equals($import->payload_digest, $importDigest)
            || ! hash_equals($revisionReview->payload_digest, hash('sha256', $revisionReviewPlain))) {
            $this->fail();
        }

        // Separate prospective, domain-separated diagnostic preimages. The
        // ordered JSON uses the persisted decoded evidence, not client fields.
        $extractionDigest = self::digest([1, 'd29c_extraction_payload', $ownerId,
            $document->id, $document->content_hash, $extraction->id, $extraction->revision,
            $extraction->parser_id, $extraction->parser_version, $payload]);
        $reviewDigest = self::digest([1, 'd29c_document_review', $ownerId, $document->id,
            $extraction->id, $extractionDigest, $review->id, $review->decision, $corrections]);

        return [
            'contract' => 'd29c_source_pins_v1',
            'owner_id' => $ownerId,
            'asset_id' => $import->asset_id,
            'document_id' => $document->id,
            'document_content_hash' => $document->content_hash,
            'extraction_id' => $extraction->id,
            'revision' => $extraction->revision,
            'parser_id' => $extraction->parser_id,
            'parser_version' => $extraction->parser_version,
            'document_review_id' => $review->id,
            'import_id' => $import->id,
            'revision_review_id' => $revisionReview->id,
            'extraction_payload_digest' => $extractionDigest,
            'document_review_digest' => $reviewDigest,
            'import_payload_digest' => $importDigest,
            'revision_review_digest' => $revisionReview->payload_digest,
            'graph_fingerprint' => $scope['graph_fingerprint'],
            'scope_digest' => $scope['scope_digest'],
            'source_item_digest' => null,
            'reviewer_id' => null,
            'classification_basis' => null,
            'classification_authority' => false,
            'activation_authority' => false,
            'posting_authority' => false,
        ];
    }

    private static function digest(array $preimage): string
    {
        return hash('sha256', json_encode($preimage, JSON_THROW_ON_ERROR));
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['nonposting' => 'Current verified document source pins are required.']);
    }
}
