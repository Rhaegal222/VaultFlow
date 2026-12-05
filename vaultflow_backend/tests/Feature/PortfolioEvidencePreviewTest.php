<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use App\Services\Reconciliation\PortfolioEvidencePreview;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PortfolioEvidencePreviewTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic portfolio item', 'type' => 'LIQUIDITY', 'balance' => '7.00']);
    }

    private function entry(Asset $asset, string $policy): array
    {
        return ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'EUR', 'cash_policy_id' => $policy,
            'exposure_components' => [['id' => $asset->id, 'kind' => 'cash']]];
    }

    public function test_exact_aggregation_unknown_and_signed_exposure(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $c = $this->asset($owner);
        $this->travelTo(new DateTimeImmutable('2051-04-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 5, 1, 2, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $registry->record($owner, $a->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2051-04-02', '1.005', 0, 'Synthetic balance');
        $registry->record($owner, $b->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2051-03-20', '1.005', 0, 'Synthetic balance');
        $scope = [$this->entry($a, $policy), $this->entry($b, $policy)];
        $service = new PortfolioEvidencePreview();
        $known = new DateTimeImmutable('2051-04-03T00:00:00Z');
        $result = $service->evaluate($owner, $scope, 'EUR', 2, '2051-04-02', $known);
        $this->assertSame('2.01', $result['declared_scope_total']);
        $this->assertSame('50.00', $result['reliability_of_known_exposure']['stale_unqualified']['percentage_of_known_exposure']);
        $this->assertFalse($result['portfolio_complete']);
        $this->assertNull($result['qualified_amount']);
        $scope[] = $this->entry($c, $policy);
        $partial = $service->evaluate($owner, $scope, 'EUR', 2, '2051-04-02', $known);
        $this->assertNull($partial['declared_scope_total']);
        $this->assertSame('2.01', $partial['known_subtotal']);
        $this->assertSame([$c->id], $partial['unknown_asset_ids']);
        $registry->record($owner, $c->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2051-04-02', '-2.01', 0, 'Synthetic liability');
        $net = $service->evaluate($owner, $scope, 'EUR', 2, '2051-04-02', $known);
        $this->assertSame('0.00', $net['declared_scope_total']);
        $this->assertSame('4.0200', bcadd($net['absolute_known_exposure'], '0', 4));
        $this->assertSame('25.00', $net['reliability_of_known_exposure']['stale_unqualified']['percentage_of_known_exposure']);
        $this->assertSame('7.00', $a->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_empty_zero_and_duplicate_scope(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 1, 0, 10, true, 0, 'Synthetic policy')['id'];
        (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2022-01-01', '0', 0, 'Synthetic zero');
        $service = new PortfolioEvidencePreview();
        $known = new DateTimeImmutable('2051-01-01T00:00:00Z');
        $empty = $service->evaluate($owner, [], 'EUR', 2, '2022-01-01', $known);
        $this->assertNull($empty['known_subtotal']);
        $this->assertFalse($empty['declared_scope_complete']);
        $entry = $this->entry($asset, $policy);
        $zero = $service->evaluate($owner, [$entry], 'EUR', 2, '2022-01-01', $known);
        $this->assertSame('0.00', $zero['declared_scope_total']);
        $this->assertNull($zero['reliability_of_known_exposure']['fresh_unqualified']['percentage_of_known_exposure']);
        $this->expectException(ValidationException::class);
        $service->evaluate($owner, [$entry, $entry], 'EUR', 2, '2022-01-01', $known);
    }

    public function test_reliability_ratio_rounds_exactly_even_just_above_tie(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $this->travelTo(new DateTimeImmutable('2051-05-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 5, 1, 1, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $registry->record($owner, $a->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2051-04-01', '1.005000001', 0, 'Synthetic stale');
        $registry->record($owner, $b->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2051-05-02', '98.994999999', 0, 'Synthetic fresh');
        $result = (new PortfolioEvidencePreview())->evaluate($owner, [$this->entry($a, $policy), $this->entry($b, $policy)],
            'EUR', 2, '2051-05-02', new DateTimeImmutable('2051-05-03T00:00:00Z'));
        $this->assertSame('1.01', $result['reliability_of_known_exposure']['stale_unqualified']['percentage_of_known_exposure']);
        $this->travelBack();
    }


    public function test_cross_asset_overlap_and_missing_identity_suppress_all_aggregates_without_inference(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $c = $this->asset($owner);
        $this->travelTo(new DateTimeImmutable('2054-03-01T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 5, 1, 2, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        foreach ([$a, $b, $c] as $asset) {
            $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR', '2054-03-01', '3.335', 0, 'Synthetic equal value');
        }
        $principal = (string) Str::uuid();
        $interest = (string) Str::uuid();
        $cash = (string) Str::uuid();
        $entryA = array_replace($this->entry($a, $policy), ['exposure_components' => [
            ['id' => $cash, 'kind' => 'cash'], ['id' => $principal, 'kind' => 'receivable_principal'],
        ]]);
        $entryB = array_replace($this->entry($b, $policy), ['exposure_components' => [
            ['id' => strtoupper($principal), 'kind' => 'custody_position'],
        ]]);
        $entryC = array_replace($this->entry($c, $policy), ['exposure_components' => [
            ['id' => $interest, 'kind' => 'accrued_interest'],
        ]]);
        $service = new PortfolioEvidencePreview();
        $evaluate = fn (array $scope) => $service->evaluate($owner, $scope, 'EUR', 2, '2054-03-01', new DateTimeImmutable('2054-03-01T10:00:00Z'));
        $blocked = $evaluate([$entryA, $entryB, $entryC]);
        $this->assertSame('overlapping_declared_exposure', $blocked['exposure_identity_status']);
        $this->assertSame([$principal], $blocked['overlapping_exposure_ids']);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $blocked['overlapping_assets_by_exposure'][$principal]);
        $this->assertSame(3, $blocked['known_count']);
        $this->assertCount(3, $blocked['items']);
        $this->assertFalse($blocked['declared_scope_complete']);
        foreach (['known_subtotal', 'declared_scope_total', 'absolute_known_exposure', 'qualified_amount'] as $field) {
            $this->assertNull($blocked[$field]);
        }
        foreach ($blocked['reliability_of_known_exposure'] as $tier) {
            $this->assertNull($tier['absolute_exposure']);
            $this->assertNull($tier['denominator']);
            $this->assertNull($tier['percentage_of_known_exposure']);
        }
        $without = $entryB;
        unset($without['exposure_components']);
        $missing = $evaluate([$entryA, $without, $entryC]);
        $this->assertSame('missing_exposure_declaration', $missing['exposure_identity_status']);
        $this->assertSame([$b->id], $missing['unmapped_asset_ids']);
        $this->assertNull($missing['known_subtotal']);
        $this->assertNull($missing['declared_scope_total']);

        // Distinct declared components can have equal values: do not infer duplication.
        $disjoint = $evaluate([$entryA, $entryC]);
        $this->assertSame('declared_disjoint', $disjoint['exposure_identity_status']);
        $this->assertSame('6.67', $disjoint['declared_scope_total']);
        $this->assertFalse($disjoint['economic_identity_verified']);
        $this->assertFalse($disjoint['principal_interest_amounts_qualified']);
        $this->assertSame('receivable_principal', $disjoint['declared_exposure_components'][$a->id][$principal]);
        $this->assertSame('accrued_interest', $disjoint['declared_exposure_components'][$c->id][$interest]);
        $this->assertFalse($disjoint['portfolio_complete']);
        $this->assertNull($disjoint['qualified_amount']);
        $this->assertFalse($disjoint['posting_authority']);
        $this->assertSame('7.00', $a->refresh()->balance);

        // A flow must never be declared as an independent asset exposure.
        $invalid = array_replace($entryC, ['exposure_components' => [['id' => $interest, 'kind' => 'realized_interest']]]);
        try {
            $evaluate([$entryA, $invalid]);
            $this->fail('Realized interest accepted as a separate exposure.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('transactions', 0);
        }
        $this->travelBack();
    }
}
