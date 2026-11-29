<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\EvidenceValuationService;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class FxEvidenceRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_direction_scope_and_historical_revision_withdrawal(): void
    {
        $owner = User::factory()->create();
        $source = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $this->travelTo(new DateTimeImmutable('2050-03-01T10:00:00Z'));
        $first = $fx->record($owner, $source, 'USD', 'EUR', '2050-02-28', '0.812500', 0, 'Synthetic rate');
        $this->assertTrue($fx->record($owner, $source, 'USD', 'EUR', '2050-02-28', '0.8125', 0, 'Synthetic rate')['replayed']);
        $old = new DateTimeImmutable('2050-03-01T23:00:00Z');
        $this->assertSame('0.8125', $fx->resolve($owner, 'USD', 'EUR', $first['revision_id'], '2050-03-02', $old, 1)['rate']);
        $this->assertNull($fx->resolve($owner, 'EUR', 'USD', $first['revision_id'], '2050-03-02', $old, 1));
        $this->assertNull($fx->resolve(User::factory()->create(), 'USD', 'EUR', $first['revision_id'], '2050-03-02', $old, 1));
        $this->travelTo(new DateTimeImmutable('2050-03-03T10:00:00Z'));
        $withdraw = $fx->record($owner, $source, 'USD', 'EUR', '2050-02-28', null, 1, 'Synthetic withdrawal', true);
        $new = new DateTimeImmutable('2050-03-04T00:00:00Z');
        $this->assertNull($fx->resolve($owner, 'USD', 'EUR', $first['revision_id'], '2050-03-04', $new, 1));
        $this->assertNull($fx->resolve($owner, 'USD', 'EUR', $withdraw['revision_id'], '2050-03-04', $new, 1)['rate']);
        $this->assertSame('stale', $fx->resolve($owner, 'USD', 'EUR', $first['revision_id'], '2050-03-04', $old, 1)['freshness']);
        $this->assertDatabaseCount('fx_evidence_revisions', 2);
        $this->travelBack();
    }

    public function test_position_conversion_rounds_once_and_preserves_oldest_date(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic FX position', 'type' => 'LIQUIDITY', 'balance' => '12.00']);
        $this->travelTo(new DateTimeImmutable('2050-06-01T10:00:00Z'));
        $policies = new ObservationSelectionPolicyRegistry();
        $qty = $policies->record($owner, 'quantity', 1, 0, 30, true, 0, 'Synthetic policy')['id'];
        $quote = $policies->record($owner, 'quote', 1, 0, 30, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2050-06-01', '1', 0, 'Synthetic quantity');
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quote', 'manual', 'USD', '2050-06-01', '1.005', 0, 'Synthetic price');
        $fx = (new FxEvidenceRegistry())->record($owner, (string) Str::uuid(), 'USD', 'EUR', '2050-05-30', '2', 0, 'Synthetic conversion');
        $service = new EvidenceValuationService();
        $known = new DateTimeImmutable('2050-06-02T00:00:00Z');
        $result = $service->positionPreview($owner, $asset->id, 'USD', 'EUR', 2, '2050-06-01', $known, $qty, $quote, $fx['revision_id'], 1);
        $this->assertSame('2.01', $result['estimate_amount']);
        $this->assertSame('201', $result['estimate_minor']);
        $this->assertSame('2050-05-30', $result['effective_on']);
        $this->assertSame('stale', $result['freshness']);
        $this->assertSame($fx['revision_id'], $result['fx']['revision_id']);
        $this->assertFalse($result['qualified']);
        $this->assertSame('12.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_zero_rate_is_rejected(): void
    {
        $this->expectException(ValidationException::class);
        (new FxEvidenceRegistry())->record(User::factory()->create(), (string) Str::uuid(), 'USD', 'EUR', '2050-01-01', '0.00', 0, 'Invalid synthetic rate');
    }
}
