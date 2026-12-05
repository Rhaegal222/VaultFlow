<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationRegistry;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ObservationRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic observation asset', 'type' => 'LIQUIDITY']);
    }

    public function test_effective_and_knowledge_cutoffs_preserve_unknown_zero_and_withdrawal(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $source = (string) Str::uuid();
        $registry = new ObservationRegistry();
        $this->travelTo(new DateTimeImmutable('2046-04-01T10:00:00Z'));
        $first = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2046-01-31', null, 0, 'Synthetic unknown');
        $this->travelTo(new DateTimeImmutable('2046-05-01T10:00:00Z'));
        $second = $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2046-01-31', '-0.000', 1, 'Synthetic observed zero');
        $this->assertSame($first['stream_id'], $second['stream_id']);
        $this->assertTrue($registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2046-01-31', '0', 1, 'Synthetic observed zero')['replayed']);
        $this->assertSame([], $registry->candidates($owner, $asset->id, 'cash_balance', '2046-01-30', new DateTimeImmutable('2046-06-01T00:00:00Z')));
        $old = $registry->candidates($owner, $asset->id, 'cash_balance', '2046-01-31', new DateTimeImmutable('2046-04-15T00:00:00Z'));
        $this->assertNull($old[0]['value']);
        $this->assertSame($first['revision_id'], $old[0]['revision_id']);
        $new = $registry->candidates($owner, $asset->id, 'cash_balance', '2046-01-31', new DateTimeImmutable('2046-05-15T00:00:00Z'));
        $this->assertSame('0', $new[0]['value']);
        $this->assertNull($new[0]['verified_at']);
        $this->travelTo(new DateTimeImmutable('2046-06-01T10:00:00Z'));
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2046-01-31', null, 2, 'Synthetic withdrawal', true);
        $this->assertSame([], $registry->candidates($owner, $asset->id, 'cash_balance', '2046-01-31', new DateTimeImmutable('2046-06-15T00:00:00Z')));
        $this->assertSame('0', $registry->candidates($owner, $asset->id, 'cash_balance', '2046-01-31', new DateTimeImmutable('2046-05-15T00:00:00Z'))[0]['value']);
        $this->assertDatabaseCount('observation_revisions', 3);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_conflicting_replay_and_foreign_asset_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $source = (string) Str::uuid();
        $registry = new ObservationRegistry();
        $registry->record($owner, $asset->id, $source, 'quantity', 'estimate', null, '2046-02-01', '0.000000000000000001', 0, 'Synthetic quantity');
        try {
            $registry->record($owner, $asset->id, $source, 'quantity', 'estimate', null, '2046-02-01', '0.000000000000000002', 0, 'Synthetic quantity');
            $this->fail('Conflicting replay accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('observation_revisions', 1);
        }
        $this->expectException(ModelNotFoundException::class);
        $registry->record(User::factory()->create(), $asset->id, $source, 'quantity', 'estimate', null, '2046-02-01', '1', 0, 'Foreign observation');
    }
}
