<?php

declare(strict_types=1);

namespace App\Contracts\Payslip;

use App\Models\Payslip;
use App\Models\PayslipSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Contract for the Payslip module's storage layer. PayslipRepository is the
 * only class allowed to implement it (and the only class allowed to touch
 * Eloquent for payslips/payslip settings) — every consumer (services)
 * depends on this interface instead.
 */
interface PayslipInterface
{
    /**
     * All payslips for a user, oldest first (chronological order is what
     * the anomaly detector needs to look at consecutive months).
     */
    public function getAllForUser(User $user): Collection;

    public function create(array $data): Payslip;

    public function getSettingsForUser(User $user): ?PayslipSetting;

    /**
     * Create or update the user's payslip anomaly-detection settings.
     */
    public function upsertSettingsForUser(User $user, array $data): PayslipSetting;
}
