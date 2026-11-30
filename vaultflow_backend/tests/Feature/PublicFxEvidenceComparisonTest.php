<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\PublicFxEvidenceComparison;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class PublicFxEvidenceComparisonTest extends TestCase
{
    use RefreshDatabase;

    public function test_exact_declared_comparison_preserves_late_recording_and_unknown_publication(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic currency asset', 'type' => 'LIQUIDITY']);
        $source = (string) Str::uuid();
        $capture = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $this->travelTo(new DateTimeImmutable('2054-03-08T10:00:00Z'));
        $receipt = $fx->record($owner, $source, 'CAD', 'JPY', '2054-03-01', '1.234567890123456789', 0, 'Synthetic declared FX');
        $foreign = $fx->record($other, $source, 'CAD', 'JPY', '2054-03-01', '1.234567890123456789', 0, 'Synthetic other owner');
        $candidate = ['capture_id' => $capture, 'provider_id' => 'synthetic-fx', 'provider_version' => 'v1',
            'manifest_fingerprint' => hash('sha256', 'synthetic manifest'), 'response_digest' => hash('sha256', 'synthetic response'),
            'base_currency' => 'CAD', 'quote_currency' => 'JPY', 'rate' => '1.234567890123456789',
            'reference_on' => '2054-03-01', 'delivery' => 'historical', 'effective_at' => null,
            'provider_at' => null, 'published_at' => null, 'acquired_at' => '2054-03-07T10:00:00Z',
            'known_at' => '2054-03-07T11:00:00Z', 'recorded_at' => '2054-03-08T09:00:00Z'];
        $compare = new PublicFxEvidenceComparison();
        $inspect = fn (array $selection, ?string $revision = null, string $recorded = '2054-03-08T12:00:00Z',
            string $known = '2054-03-08T12:00:00Z', int $age = 2) => $compare->inspect(
                $owner, $asset->id, 'CAD', 'JPY', '2054-03-01', '2054-03-02', new DateTimeImmutable($known),
                new DateTimeImmutable($recorded), $age, $revision ?? $receipt['revision_id'], $capture, $selection);
        $selection = ['status' => 'fresh', 'candidate' => $candidate];
        $result = $inspect($selection);
        $this->assertSame('equal_declared_rate', $result['comparison']);
        $this->assertSame('held', $result['status']);
        $this->assertSame('explicit_binding_contract_required', $result['blocker']);
        $this->assertNull($result['public_reference']['published_at']);
        $this->assertNull($result['public_reference']['effective_at']);
        $this->assertSame('1.234567890123456789', $result['public_reference']['rate']);
        foreach (['qualified', 'binding_authority', 'posting_authority', 'provenance_verified', 'entitlement_verified', 'statutory_authority', 'execution_authority'] as $flag) {
            $this->assertFalse($result[$flag]);
        }
        $this->assertSame('public_reference_outside_cutoff', $inspect($selection, recorded: '2054-03-07T23:00:00Z')['blocker']);
        $this->assertSame('public_reference_outside_cutoff', $inspect($selection, known: '2054-03-07T10:30:00Z')['blocker']);
        $this->assertSame('public_reference_stale', $inspect($selection, age: 0)['blocker']);
        $this->assertSame('owned_revision_unavailable', $inspect($selection, $foreign['revision_id'])['blocker']);
        foreach (['missing', 'ambiguous', 'invalidated', 'unavailable'] as $status) {
            $this->assertSame('public_reference_'.$status, $inspect(['status' => $status])['blocker']);
        }
        $this->assertSame('rate_conflict', $inspect(['status' => 'fresh', 'candidate' => array_replace($candidate, ['rate' => '1.234567890123456788'])])['blocker']);
        foreach ([['base_currency' => 'JPY', 'quote_currency' => 'CAD'], ['effective_at' => '2054-03-01T00:00:00Z'],
            ['capture_id' => (string) Str::uuid()], ['rate' => '0'], ['published_at' => '2054-03-08T12:00:00Z']] as $invalid) {
            try {
                $inspect(['status' => 'fresh', 'candidate' => array_replace($candidate, $invalid)]);
                $this->fail('Invalid public comparison accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->travelTo(new DateTimeImmutable('2054-03-09T10:00:00Z'));
        $fx->record($owner, $source, 'CAD', 'JPY', '2054-03-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($result, $inspect($selection));
        $this->assertSame('owned_revision_unavailable', $inspect($selection, known: '2054-03-09T12:00:00Z')['blocker']);
        $this->assertDatabaseCount('fx_evidence_revisions', 3);
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
