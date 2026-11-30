<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Responses\ResultResponse;
use App\Services\Reconciliation\EvidenceValuationService;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationReview;
use App\Services\Reconciliation\ObservationSelection;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Http\Request;

/** Only declared evidence, preferences and read-only previews. */
final class ObservationReconciliationController extends Controller
{
    private const METRIC = 'in:cash_balance,quantity,quote';
    private const CURRENCY = 'regex:/^[A-Z]{3}$/D';
    private const DECIMAL = 'regex:/^-?(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$/D';

    public function record(Request $request, ObservationRegistry $service): ResultResponse
    {
        $i = $request->validate([
            'asset_id' => ['required', 'uuid'], 'source_id' => ['required', 'uuid'],
            'metric' => ['required', self::METRIC], 'provenance' => ['required', 'in:manual,estimate'],
            'currency' => ['present', 'nullable', self::CURRENCY],
            'effective_on' => ['required', 'date_format:Y-m-d'],
            'value' => ['present', 'nullable', 'string', 'max:50', self::DECIMAL],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'], 'withdraw' => ['sometimes', 'boolean'],
            'verified_at' => ['prohibited'], 'qualified' => ['prohibited'],
        ]);

        return new ResultResponse($service->record($request->user(), $i['asset_id'], $i['source_id'],
            $i['metric'], $i['provenance'], $i['currency'], $i['effective_on'], $i['value'],
            (int) $i['expected_version'], $i['reason'], (bool) ($i['withdraw'] ?? false)));
    }

    public function policy(Request $request, ObservationSelectionPolicyRegistry $service): ResultResponse
    {
        $i = $request->validate([
            'metric' => ['required', self::METRIC],
            'manual_rank' => ['required', 'integer', 'min:0', 'max:100'],
            'estimate_rank' => ['required', 'integer', 'min:0', 'max:100'],
            'max_age_days' => ['required', 'integer', 'min:0', 'max:36500'],
            'fresh_first' => ['required', 'boolean'],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->record($request->user(), $i['metric'], (int) $i['manual_rank'],
            (int) $i['estimate_rank'], (int) $i['max_age_days'], (bool) $i['fresh_first'], (int) $i['expected_version'], $i['reason']));
    }

    public function select(Request $request, ObservationSelection $service): ResultResponse
    {
        $i = $request->validate($this->scopeRules() + $this->cutoffRules());
        $result = $service->select($request->user(), $i['asset_id'], $i['metric'], $i['currency'],
            $i['effective_cutoff'], new DateTimeImmutable($i['knowledge_cutoff']), $i['policy_id']);
        $result['candidate_count'] = count($result['candidates']);
        unset($result['candidates']);

        return new ResultResponse($result);
    }

    public function pin(Request $request, ObservationReview $service): ResultResponse
    {
        $i = $request->validate($this->scopeRules() + [
            'revision_id' => ['required', 'uuid'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_through' => ['required', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->pin($request->user(), $i['asset_id'], $i['metric'], $i['currency'], $i['policy_id'],
            $i['revision_id'], $i['valid_from'], $i['valid_through'], (int) $i['expected_version'], $i['reason']));
    }

    public function acknowledge(Request $request, ObservationReview $service): ResultResponse
    {
        $i = $request->validate($this->scopeRules() + [
            'revision_a' => ['required', 'uuid'], 'revision_b' => ['required', 'uuid', 'different:revision_a'],
            'effective_cutoff' => ['required', 'date_format:Y-m-d'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        return new ResultResponse($service->acknowledge($request->user(), $i['asset_id'], $i['metric'], $i['currency'],
            $i['policy_id'], $i['revision_a'], $i['revision_b'], $i['effective_cutoff'], $i['reason']));
    }

    public function reviewEvidence(Request $request, string $kind, string $id, \App\Services\Reconciliation\ObservationReviewEvidence $service): ResultResponse
    {
        $result = $service->read($request->user(), $kind, $id);
        if ($result['snapshot'] !== null) {
            $selection = &$result['snapshot']['selection_before_review'];
            $selection['candidate_count'] = count($selection['candidates']);
            unset($selection['candidates'], $result['snapshot']['same_instant_revision_ids'],
                $result['snapshot']['command_digest'], $result['snapshot']['scope']['user_id']);
            unset($selection);
        }
        return new ResultResponse($result);
    }

    public function recordFx(Request $request, FxEvidenceRegistry $service): ResultResponse
    {
        $i = $request->validate([
            'source_id' => ['required', 'uuid'],
            'base_currency' => ['required', self::CURRENCY], 'quote_currency' => ['required', self::CURRENCY, 'different:base_currency'],
            'effective_on' => ['required', 'date_format:Y-m-d'],
            'rate' => ['present', 'nullable', 'string', 'max:49', self::DECIMAL],
            'expected_version' => ['required', 'integer', 'min:0', 'max:2147483646'],
            'reason' => ['required', 'string', 'max:1000'], 'withdraw' => ['sometimes', 'boolean'],
            'verified_at' => ['prohibited'], 'qualified' => ['prohibited'],
        ]);

        return new ResultResponse($service->record($request->user(), $i['source_id'], $i['base_currency'], $i['quote_currency'],
            $i['effective_on'], $i['rate'], (int) $i['expected_version'], $i['reason'], (bool) ($i['withdraw'] ?? false)));
    }

    public function preview(Request $request, EvidenceValuationService $service): ResultResponse
    {
        $i = $request->validate($this->valuationRules());
        $known = new DateTimeImmutable($i['knowledge_cutoff']);
        $fx = $i['fx_revision_id'] ?? null;
        $age = isset($i['fx_max_age_days']) ? (int) $i['fx_max_age_days'] : null;
        $result = $i['basis'] === 'cash'
            ? $service->cashPreview($request->user(), $i['asset_id'], $i['source_currency'], $i['report_currency'],
                (int) $i['currency_scale'], $i['effective_cutoff'], $known, $i['cash_policy_id'], $fx, $age)
            : $service->positionPreview($request->user(), $i['asset_id'], $i['source_currency'], $i['report_currency'],
                (int) $i['currency_scale'], $i['effective_cutoff'], $known, $i['quantity_policy_id'], $i['quote_policy_id'], $fx, $age);
        return new ResultResponse($result);
    }

    public function captureValuation(Request $request, \App\Services\Reconciliation\ValuationEvidenceReceipt $service): ResultResponse
    {
        $i = $request->validate($this->valuationRules() + ['command_id' => ['required', 'uuid']]);
        return new ResultResponse($service->record($request->user(), $i['command_id'], $i));
    }

    public function captureReviewedValuation(Request $request, \App\Services\Reconciliation\ValuationEvidenceReceipt $service): ResultResponse
    {
        $i = $request->validate([
            'command_id' => ['required', 'uuid'], 'asset_id' => ['required', 'uuid'],
            'report_currency' => ['required', self::CURRENCY], 'currency_scale' => ['required', 'integer', 'min:0', 'max:18'],
            'effective_cutoff' => ['required', 'date_format:Y-m-d'], 'max_age_days' => ['required', 'integer', 'min:0', 'max:36500'],
            'knowledge_cutoff' => ['prohibited'], 'fx_revision_id' => ['prohibited'], 'fx_max_age_days' => ['prohibited'],
        ]);
        return new ResultResponse($service->recordReviewed($request->user(), $i['command_id'], $i));
    }

    public function valuationReceipt(Request $request, string $id, \App\Services\Reconciliation\ValuationEvidenceReceipt $service): ResultResponse
    {
        return new ResultResponse($service->read($request->user(), $id));
    }

    private function valuationRules(): array
    {
        return $this->cutoffRules() + [
            'asset_id' => ['required', 'uuid'], 'basis' => ['required', 'in:cash,position'],
            'source_currency' => ['required', self::CURRENCY], 'report_currency' => ['required', self::CURRENCY],
            'currency_scale' => ['required', 'integer', 'min:0', 'max:18'],
            'cash_policy_id' => ['required_if:basis,cash', 'prohibited_if:basis,position', 'uuid'],
            'quantity_policy_id' => ['required_if:basis,position', 'prohibited_if:basis,cash', 'uuid'],
            'quote_policy_id' => ['required_if:basis,position', 'prohibited_if:basis,cash', 'uuid'],
            'fx_revision_id' => ['nullable', 'uuid', 'required_with:fx_max_age_days'],
            'fx_max_age_days' => ['nullable', 'integer', 'min:0', 'max:36500', 'required_with:fx_revision_id'],
        ];
    }

    private function scopeRules(): array
    {
        return [
            'asset_id' => ['required', 'uuid'], 'metric' => ['required', self::METRIC],
            'currency' => ['present', 'nullable', self::CURRENCY], 'policy_id' => ['required', 'uuid'],
        ];
    }

    private function cutoffRules(): array
    {
        return [
            'effective_cutoff' => ['required', 'date_format:Y-m-d'],
            'knowledge_cutoff' => ['required', 'date_format:Y-m-d\TH:i:sP'],
        ];
    }
}
