<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts\AlertIncidentJournal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Tests\TestCase;

final class AlertIncidentJournalTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $rule = ['owner_id' => $owner->id, 'metric' => 'savings_minor', 'month' => '2024-02',
            'period' => ['start' => '2024-02-01', 'end' => '2024-02-29'],
            'currency' => 'EUR', 'scale' => 2, 'required_asset_ids' => [(string) Str::uuid()],
            'threshold_minor' => '0', 'operator' => 'gte'];
        return [$owner, $rule, (string) Str::uuid()];
    }

    private function evidence(array $rule, string $status, ?string $value): array
    {
        return $rule + ['contract' => 'scoped_monthly_actual_alert_evidence_v1', 'status' => $status,
            'value_minor' => $value, 'scope_is_owner_wide' => false, 'posting_authority' => false,
            'notification_authority' => false, 'blockers' => $status === 'known' ? [] : ['synthetic-unqualified'],
            'attestations' => [['asset_id' => $rule['required_asset_ids'][0], 'current_validity' => 'current',
                'attestation_id' => 'synthetic-attestation', 'attestation_digest' => str_repeat('a', 64)]]];
    }

    private function record(User $owner, array $rule, string $ruleId, string $status, ?string $value,
        ?string $id = null): array
    {
        // This exercises persistence with synthetic evidence, not the real P3 locked producer.
        return DB::transaction(fn () => app(AlertIncidentJournal::class)->recordLocked($owner,
            $id ?? (string) Str::uuid(), $ruleId, 1, $rule, $this->evidence($rule, $status, $value), true));
    }

    public function test_incident_opens_once_and_only_comparable_known_false_resolves(): void
    {
        [$owner, $rule, $ruleId] = $this->fixture();
        self::assertSame('no_open_incident', $this->record($owner, $rule, $ruleId, 'known', '-1')['transition']);
        $id = (string) Str::uuid();
        $opened = $this->record($owner, $rule, $ruleId, 'known', '0', $id);
        self::assertSame('opened', $opened['transition']);
        self::assertNotNull($opened['held_event_id']);
        self::assertSame($opened, $this->record($owner, $rule, $ruleId, 'known', '0', $id));
        $repeat = $this->record($owner, $rule, $ruleId, 'known', '1');
        self::assertSame('still_open', $repeat['transition']);
        self::assertNull($repeat['held_event_id']);
        foreach (['unknown', 'stale', 'error'] as $status) {
            self::assertSame('unqualified', $this->record($owner, $rule, $ruleId, $status, null)['transition']);
        }
        $this->assertDatabaseMissing('alert_incident_evaluations', ['transition' => 'resolved']);
        self::assertSame('resolved', $this->record($owner, $rule, $ruleId, 'known', '-1')['transition']);
        self::assertSame('already_resolved', $this->record($owner, $rule, $ruleId, 'known', '-1')['transition']);
        self::assertSame('reopen_requires_review', $this->record($owner, $rule, $ruleId, 'known', '1')['transition']);
        $this->assertDatabaseCount('alert_held_outbox', 1);
    }

    public function test_version_identity_and_rollback_preserve_history(): void
    {
        [$owner, $rule, $ruleId] = $this->fixture();
        $opened = $this->record($owner, $rule, $ruleId, 'known', '0');
        try {
            $this->record($owner, array_replace($rule, ['threshold_minor' => '1']), $ruleId, 'known', '0');
            self::fail('Rule version silently changed.');
        } catch (LogicException) {
            $this->assertDatabaseCount('alert_incident_evaluations', 1);
        }
        try {
            DB::transaction(function () use ($owner, $rule, $ruleId): void {
                self::assertSame('resolved', $this->record($owner, $rule, $ruleId, 'known', '-1')['transition']);
                throw new RuntimeException('Synthetic rollback.');
            });
            self::fail('Expected rollback.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic rollback.', $error->getMessage());
        }
        $this->assertDatabaseMissing('alert_incident_evaluations', ['transition' => 'resolved']);
        self::assertSame('still_open', $this->record($owner, $rule, $ruleId, 'known', '1')['transition']);
        self::assertFalse($opened['notification_authority']);
        $this->assertDatabaseCount('alert_held_outbox', 1);
    }

    public function test_database_denies_fabricated_transition_from_unknown_receipt(): void
    {
        [$owner, $rule, $ruleId] = $this->fixture();
        $opened = $this->record($owner, $rule, $ruleId, 'known', '0');
        $scope = DB::table('alert_incident_evaluations')->where('observation_id', $opened['observation_id'])->value('scope_digest');
        $observation = (string) Str::uuid();
        app(\App\Services\Alerts\AlertObservationJournal::class)->record($owner, $observation, $ruleId, 1,
            ['contract' => 'monthly_actual_alert_comparison_v1', 'evidence_status' => 'unknown', 'matches' => null,
                'posting_authority' => false, 'notification_authority' => false, 'resolution_authority' => false], false);
        try {
            DB::transaction(fn () => DB::table('alert_incident_evaluations')->insert(['user_id' => $owner->id,
                'observation_id' => $observation, 'rule_id' => $ruleId, 'rule_revision' => 1,
                'scope_digest' => $scope, 'transition' => 'resolved', 'prepare_requested' => false]));
            self::fail('Unqualified receipt resolved an incident.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseMissing('alert_incident_evaluations', ['transition' => 'resolved']);
    }
}
