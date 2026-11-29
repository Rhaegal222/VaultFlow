<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\SalaryReceiptAllocation;
use Illuminate\Http\Request;

/** Explicit reviewed evidence commands within the private full-token boundary. */
final class SalaryReconciliationController extends Controller
{
    public function declareEmployment(Request $request, SalaryObligationRegistry $service): ResultResponse
    {
        $input = $request->validate(['employment_id' => ['required', 'uuid'], 'employer_id' => ['required', 'uuid']]);
        $service->declareEmployment($request->user(), $input['employment_id'], $input['employer_id']);

        return new ResultResponse(['employment_id' => strtolower($input['employment_id']), 'identity_basis' => 'owner_declared']);
    }

    public function recordObligation(Request $request, SalaryObligationRegistry $service): ResultResponse
    {
        $input = $request->validate([
            'employment_id' => ['required', 'uuid'],
            'competence_month' => ['required', 'date_format:Y-m'],
            'payment_kind' => ['required', 'in:regular,thirteenth,fourteenth,adjustment'],
            'expected_net_minor' => ['present', 'nullable', 'integer', 'min:0', 'max:999999999999'],
            'due_date' => ['present', 'nullable', 'date_format:Y-m-d'],
            'effective_on' => ['required', 'date_format:Y-m-d'],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->record($request->user(), $input['employment_id'],
            $input['competence_month'], $input['payment_kind'],
            $input['expected_net_minor'] === null ? null : (int) $input['expected_net_minor'],
            $input['due_date'], $input['effective_on'], (int) $input['expected_version'], $input['reason']));
    }

    public function linkPayroll(Request $request, string $id, ReviewedSalaryPayrollLink $service): ResultResponse
    {
        $input = $request->validate([
            'document_id' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'declared_currency' => ['required', 'in:EUR'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->link($request->user(), $id, $input['document_id'],
            (int) $input['revision'], (int) $input['expected_version'], $input['declared_currency'], $input['reason']));
    }

    public function allocate(Request $request, string $id, SalaryReceiptAllocation $service): ResultResponse
    {
        $input = $request->validate([
            'revision_id' => ['required', 'uuid'],
            'payroll_link_id' => ['required', 'uuid'],
            'operation_id' => ['required', 'uuid'],
            'movement_ids' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'movement_ids.*' => ['required', 'uuid', 'distinct'],
            'reason' => ['required', 'string', 'max:1000'],
            'amount_minor' => ['prohibited'],
        ]);

        return new ResultResponse($service->allocate($request->user(), $id, $input['revision_id'],
            $input['payroll_link_id'], $input['operation_id'], $input['movement_ids'], $input['reason']));
    }

    public function reverse(Request $request, string $id, SalaryReceiptAllocation $service): ResultResponse
    {
        $input = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        return new ResultResponse($service->reverse($request->user(), $id, $input['reason']));
    }
}
