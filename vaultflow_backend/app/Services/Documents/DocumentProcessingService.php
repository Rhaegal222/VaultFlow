<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use App\Enums\DocumentStatus;
use App\Models\DocumentExtraction;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DocumentProcessingService
{
    public function __construct(private PopplerPdfExtractor $pdf, private DocumentTypeDetector $detector, private DocumentParserRegistry $registry) {}

    public function process(User $owner, string $id): FinancialDocument
    {
        $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
        $document = (clone $query)->firstOrFail();
        $revision = (int) $document->revision + 1;
        $previous = $document->status;
        // Explicit retries only; prevent repeated expensive parsing of the same
        // failed bytes. The existing revision compare-and-swap serializes claims.
        if (DB::table('document_state_events')->where('financial_document_id', $id)
            ->where('from_status', 'processing')->where('to_status', 'failed')->count() >= 3) {
            throw ValidationException::withMessages(['status' => 'Document failure limit reached.']);
        }
        if (! DocumentStatus::from($previous)->permits(DocumentStatus::Processing)) {
            throw ValidationException::withMessages(['status' => 'Document cannot be processed.']);
        }
        DB::transaction(function () use ($query, $document, $revision, $previous, $id) {
            if ((clone $query)->where('revision', $document->revision)->where('status', $previous)
                ->update(['revision' => $revision, 'status' => 'processing', 'validation_status' => 'unvalidated', 'processing_started_at' => now(), 'processing_error' => null, 'period_start' => null, 'period_end' => null, 'parser_version' => null, 'updated_at' => now()]) !== 1) {
                throw ValidationException::withMessages(['status' => 'Document changed.']);
            }
            $this->event($id, $previous, 'processing');
        });

        try {
            $bytes = base64_decode($document->encrypted_content, true);
            if ($bytes === false || ! hash_equals($document->content_hash, hash('sha256', $bytes))) {
                throw new RuntimeException('Invalid content.');
            }
            $ocrPages = [];
            $ocrEvidence = [];
            $ocrUsed = false;
            if ($document->mime_type === 'application/pdf') {
                $extraction = $this->pdf->extract($bytes);
                if ($extraction->pagesWithoutText() !== []) {
                    $process = new BoundedDocumentProcess();
                    $filled = (new LocalPdfOcrFallback($process, new TesseractOcrProvider($process)))->fill($bytes, $extraction);
                    $extraction = $filled['extraction'];
                    $ocrPages = array_keys($filled['ocrPages']);
                    foreach ($filled['ocrPages'] as $page => $ocrPage) {
                        $ocrEvidence[$page] = OcrEvidence::summarize($ocrPage);
                    }
                    $ocrUsed = true;
                }
            } elseif (in_array($document->mime_type, ['text/plain', 'text/csv'], true)) {
                if (strlen($bytes) > 1024 * 1024 || ! mb_check_encoding($bytes, 'UTF-8')) {
                    throw new RuntimeException('Invalid text.');
                }
                $extraction = new PdfExtraction([$bytes]);
            } elseif (in_array($document->mime_type, ['image/png', 'image/jpeg'], true)) {
                $result = (new TesseractOcrProvider(new BoundedDocumentProcess()))->recognize($bytes);
                $extraction = new PdfExtraction([$result->text]);
                if (trim($result->text) === '') {
                    throw new RuntimeException('OCR image contains no readable text.');
                }
                $ocrPages = [1];
                $ocrEvidence[1] = OcrEvidence::summarize($result);
                $ocrUsed = true;
            } else {
                throw new RuntimeException('Unsupported input.');
            }
            $classification = $this->detector->detect($extraction->text());
            $manual = DB::table('document_classifications')->where('financial_document_id', $id)
                ->where('revision', '<', $revision)->orderByDesc('revision')->first();
            $selectedType = $manual === null ? $classification->type : FinancialDocumentType::from($manual->selected_type);
            $parser = $this->registry->select($selectedType, $extraction);
            $result = $parser?->parse($extraction);
            $payload = ['type' => $selectedType->value, 'automatic_type' => $classification->type->value,
                'classification_source' => $manual === null ? 'automatic' : 'manual', 'classification_confidence' => $classification->confidence, 'fields' => $result?->fields ?? [],
                'warnings' => $result?->warnings ?? ['unsupported_or_ambiguous_document'],
                'evidence_pages' => $result?->evidencePages ?? [], 'ocr_pages' => $ocrPages,
                'ocr_used' => $ocrUsed, 'ocr_evidence' => $ocrEvidence, 'candidates' => $classification->candidates];
            // Round-trip DTOs into immutable JSON-compatible evidence; no raw document text.
            $payload = json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
            $parserId = $result?->parserId ?? 'unclassified';
            $version = $result?->parserVersion ?? '0';
        } catch (\Throwable) {
            DB::transaction(function () use ($query, $revision, $id) {
                if ((clone $query)->where('revision', $revision)->where('status', 'processing')
                    ->update(['status' => 'failed', 'processing_started_at' => null, 'processing_error' => 'extraction_failed', 'updated_at' => now()]) === 1) {
                    $this->event($id, 'processing', 'failed');
                }
            });
            throw new RuntimeException('Document processing failed; manual review required.');
        }

        $period = $this->competence($payload);

        return DB::transaction(function () use ($query, $revision, $id, $payload, $parserId, $version, $period) {
            if ((clone $query)->where('revision', $revision)->where('status', 'processing')
                ->update(['status' => 'requires_review', 'type' => $payload['type'], 'parser_version' => $version, 'processing_started_at' => null, 'processing_error' => null, 'period_start' => $period[0], 'period_end' => $period[1], 'updated_at' => now()]) !== 1) {
                throw ValidationException::withMessages(['status' => 'Document changed.']);
            }
            DocumentExtraction::create(['financial_document_id' => $id, 'revision' => $revision,
                'parser_id' => $parserId, 'parser_version' => $version, 'payload' => $payload, 'created_at' => now()]);
            $this->event($id, 'processing', 'requires_review');
            return (clone $query)->firstOrFail();
        });
    }

    /** Unverified competence metadata; confirmation remains separate. */
    private function competence(array $payload): array
    {
        $fields = $payload['fields'];
        $start = $end = null;
        if ($payload['type'] === 'medical_certificate') {
            $start = $fields['absence_start'] ?? null;
            $end = $fields['absence_end'] ?? null;
        } elseif ($payload['type'] === 'payslip' && isset($fields['period'])
            && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $fields['period'])) {
            $start = $fields['period'].'-01';
            $end = (new \DateTimeImmutable($start))->format('Y-m-t');
        } elseif (in_array($payload['type'], ['bank_statement', 'broker_statement'], true)) {
            $start = $fields['statement']['periodStart'] ?? null;
            $end = $fields['statement']['periodEnd'] ?? null;
        }
        foreach ([$start, $end] as $date) {
            if ($date !== null && (! is_string($date) || ! preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $date)
                || ! checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)))) {
                return [null, null];
            }
        }
        return $start !== null && $end !== null && $start > $end ? [null, null] : [$start, $end];
    }

    private function event(string $id, string $from, string $to): void
    {
        DocumentLifecycleService::record($id, DocumentStatus::from($from), DocumentStatus::from($to));
    }
}
