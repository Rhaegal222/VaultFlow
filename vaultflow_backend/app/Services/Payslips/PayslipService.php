<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Contracts\Payslip\PayslipInterface;
use App\Data\Payslips\PayslipData;
use App\Data\Payslips\PayslipSettingsData;
use App\Models\Payslip;
use App\Models\PayslipSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Orchestrating service for the Payslip module (STD-008 §4.4). This is the
 * only class PayslipController talks to — PayslipRepository is never
 * injected into the controller directly. Reads are delegated straight to
 * PayslipRepository (via its contract); the two specialized services,
 * PayslipExtractionService (AI extraction) and PayslipAnomalyService
 * (anomaly detection), are composed here rather than called from the
 * controller so the controller keeps a single collaborator.
 */
readonly class PayslipService
{
    public function __construct(
        private PayslipInterface $repository,
        private PayslipExtractionService $extractionService,
        private PayslipAnomalyService $anomalyService,
    ) {}

    /**
     * All payslips for the authenticated user, oldest first.
     */
    public function index(User $user): Collection
    {
        return $this->repository->getAllForUser($user);
    }

    /**
     * Extract structured data from the uploaded payslip text via AI and
     * persist it as a Payslip row.
     *
     * @throws \RuntimeException if the AI response cannot be parsed or is missing required fields
     */
    public function store(User $user, PayslipData $data): Payslip
    {
        return DB::transaction(
            fn () => $this->extractionService->extractAndStore($user, $data->text, $data->source_file_name)
        );
    }

    /**
     * Detect anomalies across the user's payslip history.
     *
     * @return array<int, array{type: string, month: string, severity: string, description: string, payslip_ids: array}>
     */
    public function anomalies(User $user): array
    {
        return $this->anomalyService->detect($user);
    }

    public function showSettings(User $user): ?PayslipSetting
    {
        return $this->repository->getSettingsForUser($user);
    }

    /**
     * Create or update the user's payslip anomaly-detection settings.
     */
    public function updateSettings(User $user, PayslipSettingsData $data): PayslipSetting
    {
        return DB::transaction(
            fn () => $this->repository->upsertSettingsForUser($user, $data->toArray())
        );
    }
}
