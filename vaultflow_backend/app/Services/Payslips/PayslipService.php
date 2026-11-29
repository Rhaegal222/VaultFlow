<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Contracts\Payslip\PayslipInterface;
use App\Data\Payslips\PayslipSettingsData;
use App\Models\FinancialDocument;
use App\Services\Documents\DocumentIngestionService;
use Illuminate\Http\UploadedFile;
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
        private DocumentIngestionService $ingestion,
        private PayslipAnomalyService $anomalyService,
    ) {}

    /**
     * All payslips for the authenticated user, oldest first.
     */
    public function index(User $user): Collection
    {
        return $this->repository->getAllForUser($user);
    }

    /** Submit original bytes to the registry; explicit processing and review follow. */
    public function submit(User $user, ?UploadedFile $file, ?string $text): FinancialDocument
    {
        if ($file !== null) {
            return $this->ingestion->ingest($user, $file);
        }
        // Use the same bounded ingestion path for text, without retaining a client filename.
        $path = tempnam(sys_get_temp_dir(), 'vf-payslip-');
        if ($path === false) {
            throw new \RuntimeException('Document intake unavailable.');
        }
        try {
            if ($text === null || file_put_contents($path, $text) !== strlen($text)) {
                throw new \RuntimeException('Document intake unavailable.');
            }
            return $this->ingestion->ingest($user, new UploadedFile($path, 'document.txt', 'text/plain', null, true));
        } finally {
            @unlink($path);
        }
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
