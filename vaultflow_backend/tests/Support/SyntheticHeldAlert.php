<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Models\User;
use App\Services\Alerts\AlertIncidentJournal;
use Illuminate\Support\Str;

final class SyntheticHeldAlert
{
    public static function open(User $owner): string
    {
        $rule = ['owner_id' => $owner->id, 'metric' => 'savings_minor', 'month' => '2040-02',
            'period' => ['start' => '2040-02-01', 'end' => '2040-02-29'],
            'currency' => 'EUR', 'scale' => 2, 'required_asset_ids' => [(string) Str::uuid()],
            'threshold_minor' => '0', 'operator' => 'gte'];
        $evidence = $rule + ['contract' => 'scoped_monthly_actual_alert_evidence_v1', 'status' => 'known',
            'value_minor' => '0', 'scope_is_owner_wide' => false, 'posting_authority' => false,
            'notification_authority' => false, 'blockers' => [], 'attestations' => [
                ['asset_id' => $rule['required_asset_ids'][0], 'current_validity' => 'current',
                    'attestation_id' => 'synthetic-attestation', 'attestation_digest' => str_repeat('a', 64)]]];
        return app(AlertIncidentJournal::class)->recordLocked($owner, (string) Str::uuid(),
            (string) Str::uuid(), 1, $rule, $evidence, true)['held_event_id'];
    }
}
