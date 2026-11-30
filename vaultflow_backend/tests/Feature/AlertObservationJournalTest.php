<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts\AlertObservationJournal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

final class AlertObservationJournalTest extends TestCase
{
    use RefreshDatabase;

    private function comparison(string $status, ?bool $matches): array
    {
        return ['contract' => 'monthly_actual_alert_comparison_v1',
            'evidence_status' => $status, 'matches' => $matches,
            'posting_authority' => false, 'notification_authority' => false, 'resolution_authority' => false];
    }

    public function test_exact_observation_replay_is_idempotent_and_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $id = (string) Str::uuid();
        $rule = (string) Str::uuid();
        $journal = app(AlertObservationJournal::class);
        $comparison = $this->comparison('known', true);
        $receipt = $journal->record($owner, $id, $rule, 1, $comparison, true);
        self::assertNotNull($receipt['held_event_id']);
        self::assertSame($receipt, $journal->record($owner, $id, $rule, 1, $comparison, true));
        $foreign = $journal->record($other, $id, $rule, 1, $comparison, true);
        self::assertNotSame($receipt['held_event_id'], $foreign['held_event_id']);
        self::assertFalse($receipt['notification_authority']);
        $this->assertDatabaseCount('alert_observation_receipts', 2);
        $this->assertDatabaseCount('alert_held_outbox', 2);

        try {
            $journal->record($owner, $id, $rule, 2, $comparison, true);
            self::fail('Changed observation identity accepted.');
        } catch (LogicException) {
            $this->assertDatabaseCount('alert_observation_receipts', 2);
            $this->assertDatabaseCount('alert_held_outbox', 2);
        }
    }

    public function test_unqualified_evidence_and_known_false_cannot_prepare_outbox(): void
    {
        $owner = User::factory()->create();
        $journal = app(AlertObservationJournal::class);
        $rule = (string) Str::uuid();
        foreach ([['known', false], ['unknown', null], ['stale', null], ['error', null]] as [$status, $matches]) {
            $id = (string) Str::uuid();
            $comparison = $this->comparison($status, $matches);
            $receipt = $journal->record($owner, $id, $rule, 1, $comparison, false);
            self::assertNull($receipt['held_event_id']);
            self::assertFalse($receipt['resolution_authority']);
            try {
                $journal->record($owner, $id, $rule, 1, $comparison, true);
                self::fail('Unqualified observation prepared an event.');
            } catch (InvalidArgumentException) {
                $this->assertDatabaseCount('alert_held_outbox', 0);
            }
        }
        $this->assertDatabaseCount('alert_observation_receipts', 4);
    }

    public function test_outer_rollback_preserves_atomicity_and_database_denies_unqualified_insert(): void
    {
        $owner = User::factory()->create();
        $journal = app(AlertObservationJournal::class);
        $id = (string) Str::uuid();
        $rule = (string) Str::uuid();
        try {
            DB::transaction(function () use ($journal, $owner, $id, $rule): void {
                $journal->record($owner, $id, $rule, 1, $this->comparison('known', true), true);
                throw new RuntimeException('Synthetic rollback.');
            });
            self::fail('Expected rollback.');
        } catch (RuntimeException $error) {
            self::assertSame('Synthetic rollback.', $error->getMessage());
        }
        $this->assertDatabaseCount('alert_observation_receipts', 0);
        $this->assertDatabaseCount('alert_held_outbox', 0);
        $journal->record($owner, $id, $rule, 1, $this->comparison('unknown', null), false);
        try {
            DB::transaction(fn () => DB::table('alert_held_outbox')->insert([
                'user_id' => $owner->id, 'observation_id' => $id,
                'event_id' => (string) Str::uuid(), 'recorded_at' => now(),
            ]));
            self::fail('Database admitted unqualified outbox.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseCount('alert_held_outbox', 0);
    }
}
