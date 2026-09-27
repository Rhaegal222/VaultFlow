<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Contracts\Payslip\PayslipInterface;
use App\Models\Payslip;
use App\Models\PayslipSetting;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class PayslipRepository implements PayslipInterface
{
    /**
     * All payslips for a user, oldest first (chronological order is what
     * the anomaly detector needs to look at consecutive months).
     */
    public function getAllForUser(User $user): Collection
    {
        return Payslip::where('user_id', $user->id)
            ->orderBy('month')
            ->get();
    }

    public function create(array $data): Payslip
    {
        return Payslip::create($data);
    }

    public function getSettingsForUser(User $user): ?PayslipSetting
    {
        return PayslipSetting::where('user_id', $user->id)->first();
    }

    /**
     * Create or update the user's payslip anomaly-detection settings.
     */
    public function upsertSettingsForUser(User $user, array $data): PayslipSetting
    {
        $settings = PayslipSetting::firstOrNew(['user_id' => $user->id]);
        $settings->fill($data);
        $settings->user_id = $user->id;
        $settings->save();

        return $settings;
    }
}
