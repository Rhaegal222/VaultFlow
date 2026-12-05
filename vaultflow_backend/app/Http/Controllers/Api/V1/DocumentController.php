<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Payslips\PayslipImportReceipt;
use App\Http\Controllers\Controller;
use App\Responses\ErrorResponse;
use Illuminate\Validation\ValidationException;
use App\Models\FinancialDocument;
use App\Enums\FinancialDocumentType;
use App\Services\Documents\DocumentClassificationService;
use Illuminate\Validation\Rule;
use App\Responses\ResultResponse;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use Illuminate\Http\Request;
use RuntimeException;

final class DocumentController extends Controller
{
    private function owned(Request $request)
    {
        return FinancialDocument::query()->where('user_id', $request->user()->getKey());
    }

    private function metadata(FinancialDocument $document): array
    {
        return $document->only(['id', 'size_bytes', 'mime_type', 'source', 'type', 'status',
            'validation_status', 'revision', 'period_start', 'period_end', 'parser_version', 'created_at', 'updated_at']);
    }

    public function index(Request $request): ResultResponse
    {
        $input = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000']]);
        $page = $this->owned($request)->select(['id', 'size_bytes', 'mime_type', 'source', 'type', 'status',
            'validation_status', 'revision', 'period_start', 'period_end', 'parser_version', 'created_at', 'updated_at'])
            ->orderByDesc('created_at')->orderByDesc('id')->paginate((int) ($input['per_page'] ?? 20));
        $page->through(fn (FinancialDocument $doc) => $this->metadata($doc));
        return new ResultResponse($page);
    }

    public function store(Request $request, DocumentIngestionService $service): ResultResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:5120']]);
        $document = $service->ingest($request->user(), $request->file('file'));
        return new ResultResponse($this->metadata($document), 'Document received', 200);
    }

    public function show(Request $request, string $id): ResultResponse
    {
        $document = $this->owned($request)->whereKey($id)->first();
        abort_if($document === null, 404, 'Document not found.');
        return new ResultResponse($this->metadata($document));
    }

    public function process(Request $request, string $id, DocumentProcessingService $service): ResultResponse
    {
        $this->show($request, $id);
        try {
            $document = $service->process($request->user(), $id);
        } catch (RuntimeException) {
            abort(422, 'Document processing failed.');
        }
        return new ResultResponse($this->metadata($document));
    }

    public function extraction(Request $request, string $id, string $revision, DocumentReviewService $service): ResultResponse
    {
        $this->show($request, $id);
        $exists = \App\Models\DocumentExtraction::query()->where('financial_document_id', $id)
            ->where('revision', (int) $revision)->exists();
        abort_unless($exists, 404, 'Extraction not found.');
        $evidence = $service->evidence($request->user(), $id, (int) $revision);
        return new ResultResponse(['revision' => $evidence->revision, 'parser_id' => $evidence->parser_id,
            'parser_version' => $evidence->parser_version, 'evidence' => $evidence->payload]);
    }

    public function history(Request $request, string $id): ResultResponse
    {
        $this->show($request, $id);
        $input = $request->validate(['per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000']]);
        $page = \App\Models\DocumentExtraction::query()->where('financial_document_id', $id)
            ->select(['id', 'revision', 'parser_id', 'parser_version', 'created_at'])
            ->orderByDesc('revision')->paginate((int) ($input['per_page'] ?? 20));
        $reviews = \App\Models\DocumentReview::query()->whereIn('document_extraction_id', $page->getCollection()->pluck('id'))
            ->get()->keyBy('document_extraction_id');
        $page->through(static function ($extraction) use ($reviews) {
            $review = $reviews->get($extraction->id);
            return ['revision' => $extraction->revision, 'parser_id' => $extraction->parser_id,
                'parser_version' => $extraction->parser_version, 'created_at' => $extraction->created_at,
                'decision' => $review?->decision, 'reviewed_at' => $review?->created_at];
        });
        return new ResultResponse($page);
    }

    public function reviewDetail(Request $request, string $id, string $revision, DocumentReviewService $service): ResultResponse
    {
        $this->show($request, $id);
        $extraction = \App\Models\DocumentExtraction::query()->where('financial_document_id', $id)
            ->where('revision', (int) $revision)->first();
        abort_if($extraction === null, 404, 'Extraction not found.');
        $review = \App\Models\DocumentReview::query()->where('document_extraction_id', $extraction->id)->first();
        abort_if($review === null, 404, 'Review not found.');
        return new ResultResponse(['revision' => $extraction->revision, 'decision' => $review->decision,
            'corrections' => $review->corrections, 'reviewed_at' => $review->created_at]);
    }

    public function review(Request $request, string $id, DocumentReviewService $service): ResultResponse
    {
        $this->show($request, $id);
        $input = $request->validate(['revision' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'decision' => ['required', 'in:confirm,reject'], 'corrections' => ['sometimes', 'array', 'max:7']]);
        $exists = \App\Models\DocumentExtraction::query()->where('financial_document_id', $id)
            ->where('revision', $input['revision'])->exists();
        abort_unless($exists, 404, 'Extraction not found.');
        return new ResultResponse($this->metadata($service->decide($request->user(), $id,
            (int) $input['revision'], $input['decision'], $input['corrections'] ?? [])));
    }

    public function observePayslipImport(Request $request, string $id, \App\Services\Payslips\PayslipImportObservation $service): ResultResponse
    {
        $input = $request->validate(['revision' => ['required', 'integer', 'min:1', 'max:2147483647']]);
        $observation = $service->observe($request->user(), $id, (int) $input['revision']);
        abort_if($observation === null, 404, 'Document not found.');

        return new ResultResponse($observation);
    }

    public function importPayslip(Request $request, string $id, \App\Services\Payslips\ReviewedPayslipImportService $service): ResultResponse|ErrorResponse
    {
        // PostgreSQL UUID equality ignores case; receipt identity uses canonical UUID text.
        $id = strtolower($id);
        $this->show($request, $id);
        $input = $request->validate(['revision' => ['required', 'integer', 'min:1', 'max:2147483647']]);
        $revision = (int) $input['revision'];
        try {
            $payslip = $service->import($request->user(), $id, $revision);
        } catch (ValidationException) {
            return new ErrorResponse('Payslip import rejected.', 422, ['code' => 'PAYSLIP_IMPORT_REJECTED']);
        }

        $receipt = PayslipImportReceipt::fromImported($request->user(), $id, $revision, $payslip);

        return new ResultResponse($receipt->toArray());
    }

    public function classify(Request $request, string $id, DocumentClassificationService $service): ResultResponse
    {
        $this->show($request, $id);
        $input = $request->validate(['revision' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'type' => ['required', Rule::enum(FinancialDocumentType::class)]]);
        return new ResultResponse($this->metadata($service->classify($request->user(), $id,
            (int) $input['revision'], FinancialDocumentType::from($input['type']))));
    }

    public function destroy(Request $request, string $id, \App\Services\Documents\DocumentRetentionService $service): ResultResponse
    {
        $service->delete($request->user(), $id);
        return new ResultResponse(null, 'Document deleted');
    }
}
