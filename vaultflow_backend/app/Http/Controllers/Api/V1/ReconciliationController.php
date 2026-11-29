<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Reconciliation\DateRange;
use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\CurrentSalaryReconciliation;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementOverlapReview;
use App\Services\Reconciliation\StatementProcessingRuns;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** All routes are inside the private, full-token document boundary. */
final class ReconciliationController extends Controller
{
    public function imports(Request $request): ResultResponse
    {
        [$page, $limit] = $this->page($request);
        $rows = DB::table('statement_imports')->where('user_id', $request->user()->getKey())
            ->orderByDesc('known_at')->orderBy('id')->offset(($page - 1) * $limit)->limit($limit + 1)
            ->get(['id', 'asset_id', 'financial_document_id', 'document_extraction_id', 'period_start',
                'period_end', 'currency', 'currency_scale', 'status', 'row_count', 'known_at']);

        return new ResultResponse(['basis' => 'historical_ingestion', 'page' => $page,
            'items' => $rows->take($limit)->values(), 'has_more' => $rows->count() > $limit]);
    }

    public function rows(Request $request, string $id): ResultResponse
    {
        [$page, $limit] = $this->page($request);
        $batch = DB::table('statement_imports')->where('user_id', $request->user()->getKey())->where('id', $id)->first(['id', 'currency', 'currency_scale']);
        abort_if($batch === null, 404, 'Import not found.');
        $rows = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('i.user_id', $request->user()->getKey())->where('i.id', $id)
            ->orderBy('r.source_page')->orderBy('r.source_row')->offset(($page - 1) * $limit)->limit($limit + 1)
            ->get(['r.id', 'r.source_page', 'r.source_row', 'r.booking_date', 'r.value_date', 'r.amount_minor']);
        return new ResultResponse(['basis' => 'historical_source_rows', 'page' => $page, 'import_id' => $id,
            'currency' => $batch->currency, 'currency_scale' => (int) $batch->currency_scale,
            'items' => $rows->take($limit)->values(), 'has_more' => $rows->count() > $limit]);
    }

    public function submit(Request $request, StatementProcessingRuns $runs): ResultResponse
    {
        $input = $request->validate([
            'document_id' => ['required', 'uuid'], 'asset_id' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:1', 'max:2147483647'], 'operation_id' => ['required', 'uuid'],
        ]);
        $id = $runs->submit($request->user(), $input['document_id'], (int) $input['revision'], $input['asset_id'], $input['operation_id']);

        return new ResultResponse(['id' => $id], 'Accepted', 202);
    }

    public function runStatus(Request $request, string $id, StatementProcessingRuns $runs): ResultResponse
    {
        return new ResultResponse($runs->status($request->user(), $id));
    }

    public function reviewOverlap(Request $request, string $id, StatementOverlapReview $service): ResultResponse
    {
        $input = $request->validate([
            'mapping' => ['present', 'array', 'max:10000'],
            'mapping.*' => ['nullable', 'uuid'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->review($request->user(), $id, $input['mapping'], $input['reason']));
    }

    public function transferWindow(Request $request, \App\Services\Reconciliation\TransferWindowRegistry $service): ResultResponse
    {
        return new ResultResponse($service->current($request->user()));
    }

    public function configureTransferWindow(Request $request, \App\Services\Reconciliation\TransferWindowRegistry $service): ResultResponse
    {
        $i = $request->validate([
            'window_days' => ['required', 'integer', 'min:0', 'max:366'],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->record($request->user(), (int) $i['window_days'], (int) $i['expected_version'], $i['reason']));
    }

    public function confirmTransfer(Request $request, StagedTransferReconciliation $service): ResultResponse
    {
        $input = $request->validate([
            'outflow_id' => ['required', 'uuid'],
            'inflow_id' => ['required', 'uuid', 'different:outflow_id'],
            'window_days' => ['prohibited'],
        ]);

        return new ResultResponse($service->confirmExact($request->user(), $input['outflow_id'], $input['inflow_id']));
    }

    public function confirmResidual(Request $request, StagedTransferReconciliation $service): ResultResponse
    {
        $input = $request->validate([
            'outflow_id' => ['required', 'uuid'], 'inflow_id' => ['required', 'uuid', 'different:outflow_id'],
            'classification' => ['required', 'in:fee,other'], 'reason' => ['required', 'string', 'max:1000'],
            'window_days' => ['prohibited'], 'residual_minor' => ['prohibited'],
        ]);

        return new ResultResponse($service->confirmResidual($request->user(), $input['outflow_id'], $input['inflow_id'],
            $input['classification'], $input['reason']));
    }

    public function confirmReviewedExact(Request $request, StagedTransferReconciliation $service): ResultResponse
    {
        $i = $this->reviewedPair($request);

        return new ResultResponse($service->confirmReviewedExact($request->user(), $i['outflow_id'], $i['inflow_id'], $i['reason']));
    }

    public function rejectCandidate(Request $request, StagedTransferReconciliation $service): ResultResponse
    {
        $i = $this->reviewedPair($request);

        return new ResultResponse($service->rejectCandidate($request->user(), $i['outflow_id'], $i['inflow_id'], $i['reason']));
    }

    private function reviewedPair(Request $request): array
    {
        return $request->validate([
            'outflow_id' => ['required', 'uuid'], 'inflow_id' => ['required', 'uuid', 'different:outflow_id'],
            'reason' => ['required', 'string', 'max:1000'], 'window_days' => ['prohibited'],
            'residual_minor' => ['prohibited'],
        ]);
    }

    public function reopenCandidate(Request $request, string $id, StagedTransferReconciliation $service): ResultResponse
    {
        $i = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new ResultResponse($service->reopenCandidate($request->user(), $id, $i['reason']));
    }

    public function transferState(Request $request, string $id, \App\Services\Reconciliation\CurrentTransferDecision $service): ResultResponse
    {
        return new ResultResponse($service->forDecision($request->user(), $id));
    }

    public function reverseTransfer(Request $request, string $id, StagedTransferReconciliation $service): ResultResponse
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new ResultResponse($service->reverse($request->user(), $id, $input['reason']));
    }

    public function completeness(Request $request, StatementCompletenessService $service): ResultResponse
    {
        $input = $request->validate([
            'start' => ['required', 'date_format:Y-m-d'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'account_ids' => ['present', 'nullable', 'array', 'max:100'],
            'account_ids.*' => ['required', 'uuid', 'distinct'],
        ]);

        return new ResultResponse($service->evaluate($request->user(), new DateRange($input['start'], $input['end']), $input['account_ids']));
    }

    public function salary(Request $request, string $id, CurrentSalaryReconciliation $service): ResultResponse
    {
        return new ResultResponse($service->forObligation($request->user(), $id));
    }

    private function page(Request $request): array
    {
        $input = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        return [(int) ($input['page'] ?? 1), (int) ($input['per_page'] ?? 50)];
    }
}
