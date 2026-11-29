<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Data\Documents\PdfExtraction;
use App\Enums\FinancialDocumentType;
use App\Models\DocumentExtraction;
use App\Models\FinancialDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DocumentProcessingService
{
    public function __construct(private SmalotPdfExtractor $pdf, private DocumentTypeDetector $detector) {}

    public function process(User $owner, string $id): FinancialDocument
    {
        $query = FinancialDocument::query()->where('user_id', $owner->getKey())->whereKey($id);
        $document = (clone $query)->firstOrFail();
        $revision = (int) $document->revision + 1;
        $previous = $document->status;
        if (! in_array($previous, ['received', 'pending', 'failed', 'requires_review', 'rejected'], true)) {
            throw ValidationException::withMessages(['status' => 'Document cannot be processed.']);
        }
        DB::transaction(function () use ($query, $document, $revision, $previous, $id) {
            if ((clone $query)->where('revision', $document->revision)->where('status', $previous)
                ->update(['revision' => $revision, 'status' => 'processing', 'validation_status' => 'unvalidated', 'updated_at' => now()]) !== 1) {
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
            $ocrUsed = false;
            if ($document->mime_type === 'application/pdf') {
                $extraction = $this->pdf->extract($bytes);
                if ($extraction->pagesWithoutText() !== []) {
                    $process = new BoundedDocumentProcess();
                    $filled = (new LocalPdfOcrFallback($process, new TesseractOcrProvider($process)))->fill($bytes, $extraction);
                    $extraction = $filled['extraction'];
                    $ocrPages = array_keys($filled['ocrPages']);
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
                $ocrPages = [1];
                $ocrUsed = true;
            } else {
                throw new RuntimeException('Unsupported input.');
            }
            $classification = $this->detector->detect($extraction->text());
            $registry = new DocumentParserRegistry();
            foreach ([new BancoPostaStatementParser(), new TradeRepublicStatementParser(), new PayslipDocumentParser(), new MedicalCertificateParser()] as $parser) {
                $registry->register($parser);
            }
            foreach ([FinancialDocumentType::EmploymentContract, FinancialDocumentType::TaxCertificate,
                FinancialDocumentType::TaxDocument, FinancialDocumentType::LoanDocument] as $type) {
                $registry->register(new LabelledFinancialDocumentParser($type));
            }
            $parser = $registry->select($classification->type, $extraction);
            $result = $parser?->parse($extraction);
            $payload = ['type' => $classification->type->value, 'fields' => $result?->fields ?? [],
                'warnings' => $result?->warnings ?? ['unsupported_or_ambiguous_document'],
                'evidence_pages' => $result?->evidencePages ?? [], 'ocr_pages' => $ocrPages,
                'ocr_used' => $ocrUsed, 'candidates' => $classification->candidates];
            // Round-trip DTOs into immutable JSON-compatible evidence; no raw document text.
            $payload = json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
            $parserId = $result?->parserId ?? 'unclassified';
            $version = $result?->parserVersion ?? '0';
        } catch (\Throwable) {
            DB::transaction(function () use ($query, $revision, $id) {
                if ((clone $query)->where('revision', $revision)->where('status', 'processing')
                    ->update(['status' => 'failed', 'updated_at' => now()]) === 1) {
                    $this->event($id, 'processing', 'failed');
                }
            });
            throw new RuntimeException('Document processing failed; manual review required.');
        }

        return DB::transaction(function () use ($query, $revision, $id, $payload, $parserId, $version) {
            if ((clone $query)->where('revision', $revision)->where('status', 'processing')
                ->update(['status' => 'requires_review', 'type' => $payload['type'], 'parser_version' => $version, 'updated_at' => now()]) !== 1) {
                throw ValidationException::withMessages(['status' => 'Document changed.']);
            }
            DocumentExtraction::create(['financial_document_id' => $id, 'revision' => $revision,
                'parser_id' => $parserId, 'parser_version' => $version, 'payload' => $payload, 'created_at' => now()]);
            $this->event($id, 'processing', 'requires_review');
            return (clone $query)->firstOrFail();
        });
    }

    private function event(string $id, string $from, string $to): void
    {
        DB::table('document_state_events')->insert(['financial_document_id' => $id,
            'from_status' => $from, 'to_status' => $to, 'created_at' => now()]);
    }
}
