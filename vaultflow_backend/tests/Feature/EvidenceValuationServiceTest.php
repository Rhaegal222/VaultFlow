<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\EvidenceValuationService;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class EvidenceValuationServiceTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic valuation asset', 'type' => 'LIQUIDITY', 'balance' => '19.00']);
    }

    private function policy(User $owner, string $metric): string
    {
        return (new ObservationSelectionPolicyRegistry())->record($owner, $metric, 5, 2, 10, true, 0, 'Synthetic preview policy')['id'];
    }

    public function test_exact_quantity_quote_half_even_oldest_date_and_missing_fx(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $this->travelTo(new DateTimeImmutable('2049-05-01T10:00:00Z'));
        $quantityPolicy = $this->policy($owner, 'quantity');
        $quotePolicy = $this->policy($owner, 'quote');
        $quantity = $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2049-04-01', '1', 0, 'Synthetic quantity');
        $source = (string) Str::uuid();
        $quote = $registry->record($owner, $asset->id, $source, 'quote', 'estimate', 'EUR', '2049-05-01', '1.005', 0, 'Synthetic quote');
        $service = new EvidenceValuationService();
        $known = new DateTimeImmutable('2049-05-02T00:00:00Z');
        $first = $service->positionPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-05-01', $known, $quantityPolicy, $quotePolicy);
        $this->assertSame('1.00', $first['estimate_amount']);
        $this->assertSame('100', $first['estimate_minor']);
        $this->assertSame('2049-04-01', $first['effective_on']);
        $this->assertSame('stale', $first['freshness']);
        $this->assertSame($quantity['revision_id'], $first['components']['quantity']['revision_id']);
        $this->assertSame($quote['revision_id'], $first['components']['quote']['revision_id']);
        $this->assertFalse($first['qualified']);
        $this->assertNull($first['qualified_amount']);
        $fx = $service->positionPreview($owner, $asset->id, 'EUR', 'USD', 2, '2049-05-01', $known, $quantityPolicy, $quotePolicy);
        $this->assertSame('unknown', $fx['status']);
        $this->assertSame(['fx'], $fx['missing']);
        $this->assertNull($fx['estimate_amount']);
        $this->travelTo(new DateTimeImmutable('2049-05-03T10:00:00Z'));
        $registry->record($owner, $asset->id, $source, 'quote', 'estimate', 'EUR', '2049-05-01', '1.015', 1, 'Synthetic revised quote');
        $second = $service->positionPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-05-01', new DateTimeImmutable('2049-05-04T00:00:00Z'), $quantityPolicy, $quotePolicy);
        $this->assertSame('1.02', $second['estimate_amount']);
        $this->assertSame('1.00', $service->positionPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-05-01', $known, $quantityPolicy, $quotePolicy)['estimate_amount']);
        $this->assertSame('19.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_zero_unknown_signed_cash_and_discrepancy_remain_distinct(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $registry = new ObservationRegistry();
        $this->travelTo(new DateTimeImmutable('2049-06-01T10:00:00Z'));
        $cashPolicy = $this->policy($owner, 'cash_balance');
        $quantityPolicy = $this->policy($owner, 'quantity');
        $quotePolicy = $this->policy($owner, 'quote');
        $known = new DateTimeImmutable('2049-06-02T00:00:00Z');
        $service = new EvidenceValuationService();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2049-06-01', '0', 0, 'Synthetic zero quantity');
        $unknown = $service->positionPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-06-01', $known, $quantityPolicy, $quotePolicy);
        $this->assertSame(['quote'], $unknown['missing']);
        $this->assertNull($unknown['estimate_amount']);
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quote', 'manual', 'EUR', '2049-06-01', '3.25', 0, 'Synthetic price');
        $zero = $service->positionPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-06-01', $known, $quantityPolicy, $quotePolicy);
        $this->assertSame('0.00', $zero['estimate_amount']);
        $this->assertSame('0', $zero['estimate_minor']);
        foreach (['-3.125', '-5.125'] as $value) {
            $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2049-06-01', $value, 0, 'Synthetic signed balance');
        }
        $cash = $service->cashPreview($owner, $asset->id, 'EUR', 'EUR', 2, '2049-06-01', $known, $cashPolicy);
        $this->assertContains($cash['estimate_amount'], ['-3.12', '-5.12']);
        $this->assertCount(1, $cash['discrepancies']);
        $this->assertNull($cash['qualified_amount']);
        $this->assertSame('19.00', $asset->refresh()->balance);
        $this->travelBack();
    }
}
