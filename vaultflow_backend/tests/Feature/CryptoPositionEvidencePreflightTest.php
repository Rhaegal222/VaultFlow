<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\FinancialPlanning\MarketData\CryptoPositionEvidencePreflight;
use App\Services\FinancialPlanning\MarketData\InstrumentCatalogRepository;
use App\Services\FinancialPlanning\MarketData\InstrumentVersion;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class CryptoPositionEvidencePreflightTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $this->travelTo(new DateTimeImmutable('2020-03-01T10:00:00Z'));
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic position',
            'type' => 'CRYPTO', 'crypto_config' => ['coin_id' => 'synthetic-coin', 'quantity' => '77']]);
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'quantity', 3, 3, 2, true, 0, 'Synthetic policy')['id'];
        $this->catalog('synthetic-instrument');

        return [$owner, $asset, $policy];
    }

    private function catalog(string $id): void
    {
        (new InstrumentCatalogRepository())->record(new InstrumentVersion($id, 1, 'crypto', 'EUR',
            'COINGECKO', null, ['coingecko' => 'synthetic-coin'], 'active',
            new DateTimeImmutable('2020-01-01T00:00:00Z'), new DateTimeImmutable('2020-01-02T00:00:00Z'),
            'synthetic-catalog'));
    }

    private function inspect(User $owner, Asset $asset, string $policy, string $instrument = 'synthetic-instrument',
        string $effective = '2020-03-01T12:00:00Z', string $day = '2020-03-01'): array
    {
        $cutoff = new DateTimeImmutable($effective);

        return (new CryptoPositionEvidencePreflight())->inspect($owner, $asset->id, $policy,
            $instrument, 1, $day, $cutoff, new DateTimeImmutable('2020-03-03T12:00:00Z'),
            new DateTimeImmutable('2099-03-03T12:00:00Z'));
    }

    public function test_owner_scoped_quantity_is_read_without_legacy_fallback_or_authority(): void
    {
        [$owner, $asset, $policy] = $this->fixture();
        $missing = $this->inspect($owner, $asset, $policy);
        self::assertSame('unknown', $missing['quantity_status']);
        self::assertNull($missing['declared_quantity']);
        self::assertSame('current_alias_matches_declared_catalog', $missing['identity_status']);
        $revision = (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(),
            'quantity', 'manual', null, '2020-03-01', '0', 0, 'Synthetic zero');
        $zero = $this->inspect($owner, $asset, $policy);
        self::assertSame('declared_candidate', $zero['quantity_status']);
        self::assertSame('0', $zero['declared_quantity']);
        self::assertSame($revision['revision_id'], $zero['quantity_revision_id']);
        foreach ([$missing, $zero] as $result) {
            self::assertSame('held', $result['status']);
            self::assertFalse($result['historical_identity_bound']);
            self::assertFalse($result['quantity_recorded_cutoff_supported']);
            self::assertFalse($result['coherent_snapshot_proven']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['posting_authority']);
            self::assertNull($result['estimate_amount']);
            self::assertNull($result['cost_basis_amount']);
        }
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('observation_revisions', 1);
    }

    public function test_stale_conflicting_and_withdrawn_quantities_are_held(): void
    {
        [$owner, $asset, $policy] = $this->fixture();
        $registry = new ObservationRegistry();
        $a = (string) Str::uuid();
        $b = (string) Str::uuid();
        $registry->record($owner, $asset->id, $a, 'quantity', 'manual', null, '2020-02-01', '4', 0, 'Synthetic stale');
        self::assertSame('stale', $this->inspect($owner, $asset, $policy)['quantity_status']);
        $registry->record($owner, $asset->id, $a, 'quantity', 'manual', null, '2020-03-01', '3', 0, 'Synthetic candidate');
        $registry->record($owner, $asset->id, $b, 'quantity', 'manual', null, '2020-03-01', '5', 0, 'Synthetic conflict');
        $conflict = $this->inspect($owner, $asset, $policy);
        self::assertSame('conflicting', $conflict['quantity_status']);
        self::assertNull($conflict['declared_quantity']);
        $this->travelTo(new DateTimeImmutable('2020-03-02T10:00:00Z'));
        $registry->record($owner, $asset->id, $a, 'quantity', 'manual', null, '2020-03-01', null, 1, 'Synthetic withdrawal', true);
        $registry->record($owner, $asset->id, $b, 'quantity', 'manual', null, '2020-03-01', null, 1, 'Synthetic withdrawal', true);
        $withdrawn = $this->inspect($owner, $asset, $policy);
        self::assertSame('withdrawn', $withdrawn['quantity_status']);
        self::assertNull($withdrawn['declared_quantity']);
    }

    public function test_current_alias_mismatch_and_ambiguity_never_bind_instrument(): void
    {
        [$owner, $asset, $policy] = $this->fixture();
        self::assertSame('catalog_scope_mismatch', $this->inspect($owner, $asset, $policy, 'other-instrument')['identity_status']);
        $this->catalog('synthetic-other');
        $ambiguous = $this->inspect($owner, $asset, $policy);
        self::assertSame('ambiguous_catalog', $ambiguous['identity_status']);
        self::assertFalse($ambiguous['historical_identity_bound']);
        self::assertNull($ambiguous['estimate_amount']);
    }

    public function test_foreign_asset_is_rejected_before_selecting_quantity(): void
    {
        [$owner, $asset, $policy] = $this->fixture();
        $this->expectException(ModelNotFoundException::class);
        $this->inspect(User::factory()->create(), $asset, $policy);
    }

    public function test_inconsistent_civil_cutoff_is_rejected(): void
    {
        [$owner, $asset, $policy] = $this->fixture();
        $this->expectException(InvalidArgumentException::class);
        $this->inspect($owner, $asset, $policy, day: '2020-03-02');
    }
}
