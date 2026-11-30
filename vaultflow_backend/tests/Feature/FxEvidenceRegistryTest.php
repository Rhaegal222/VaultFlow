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

    public function test_fx_history_binding_chronology_and_owner_erasure(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $source = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $db = \Illuminate\Support\Facades\DB::class;
        $this->travelTo(new DateTimeImmutable('2051-01-03T10:00:00Z'));
        $first = $fx->record($owner, $source, 'CAD', 'JPY', '2051-01-02', '1.23456789', 0, 'Synthetic first');
        $foreign = $fx->record($other, $source, 'CAD', 'JPY', '2051-01-02', '2', 0, 'Synthetic separate owner');
        $known = new DateTimeImmutable('2051-01-03T12:00:00Z');
        $original = $fx->resolve($owner, 'CAD', 'JPY', $first['revision_id'], '2051-01-03', $known, 4);
        $this->assertSame('authenticated_revision_binding', $original['evidence_integrity']);
        $row = (array) $db::table('fx_evidence_revisions')->where('id', $first['revision_id'])->first();
        foreach ([
            ['version' => 3],
            ['version' => 2, 'known_at' => '2051-01-02 10:00:00+00'],
            ['version' => 2, 'encrypted_binding' => null],
        ] as $changes) {
            $this->rejectSql(fn () => $db::table('fx_evidence_revisions')->insert(array_replace($row, ['id' => (string) Str::uuid()], $changes)));
        }
        $this->rejectSql(fn () => $db::table('fx_evidence_streams')->where('id', $first['stream_id'])->update(['base_currency' => 'EUR']));
        $this->rejectSql(fn () => $db::table('fx_evidence_revisions')->where('id', $first['revision_id'])->update(['rate' => '2']));
        $this->rejectSql(fn () => $db::table('fx_evidence_streams')->where('id', $first['stream_id'])->delete());
        $this->rejectSql(fn () => $db::table('fx_evidence_revisions')->where('id', $first['revision_id'])->delete());

        $this->travelTo(new DateTimeImmutable('2051-01-04T10:00:00Z'));
        $second = $fx->record($owner, $source, 'CAD', 'JPY', '2051-01-02', '1.5', 1, 'Synthetic revised');
        $this->assertSame($original, $fx->resolve($owner, 'CAD', 'JPY', $first['revision_id'], '2051-01-03', $known, 4));
        $this->assertTrue($fx->record($owner, $source, 'CAD', 'JPY', '2051-01-02', '1.500', 1, 'Synthetic revised')['replayed']);
        // Structurally valid but copied ciphertext cannot authenticate a new identity.
        $copied = (array) $db::table('fx_evidence_revisions')->where('id', $second['revision_id'])->first();
        $forged = (string) Str::uuid();
        $db::table('fx_evidence_revisions')->insert(array_replace($copied, ['id' => $forged, 'version' => 3]));
        $later = new DateTimeImmutable('2051-01-04T12:00:00Z');
        $this->assertNull($fx->resolve($owner, 'CAD', 'JPY', $second['revision_id'], '2051-01-04', $later, 4));
        foreach ([
            fn () => $fx->resolve($owner, 'CAD', 'JPY', $forged, '2051-01-04', $later, 4),
            fn () => $fx->record($owner, $source, 'CAD', 'JPY', '2051-01-02', '1.5', 2, 'Synthetic revised'),
        ] as $action) {
            try {
                $action();
                $this->fail('Copied FX evidence accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame($original, $fx->resolve($owner, 'CAD', 'JPY', $first['revision_id'], '2051-01-03', $known, 4));
        $owner->delete();
        $this->assertDatabaseCount('fx_evidence_streams', 1);
        $this->assertDatabaseCount('fx_evidence_revisions', 1);
        $this->assertDatabaseHas('fx_evidence_revisions', ['id' => $foreign['revision_id']]);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_three_eighteen_digit_factors_are_exact_before_single_rounding(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic precision asset', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $this->travelTo(new DateTimeImmutable('2051-03-01T10:00:00Z'));
        $policies = new ObservationSelectionPolicyRegistry();
        $qty = $policies->record($owner, 'quantity', 1, 0, 30, true, 0, 'Synthetic policy')['id'];
        $quote = $policies->record($owner, 'quote', 1, 0, 30, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $factor = '1.000000000000000001';
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2051-03-01', $factor, 0, 'Synthetic quantity');
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quote', 'manual', 'CAD', '2051-03-01', $factor, 0, 'Synthetic quote');
        $fx = new FxEvidenceRegistry();
        $source = (string) Str::uuid();
        $rate = $fx->record($owner, $source, 'CAD', 'JPY', '2051-03-01', $factor, 0, 'Synthetic rate');
        $cutoff = new DateTimeImmutable('2051-03-01T12:00:00Z');
        $valuation = new EvidenceValuationService();
        $result = $valuation->positionPreview($owner, $asset->id, 'CAD', 'JPY', 18, '2051-03-01', $cutoff, $qty, $quote, $rate['revision_id'], 0);
        // Independent binomial oracle: (1 + 10^-18)^3.
        $this->assertSame('1.000000000000000003000000000000000003000000000000000001', $result['unrounded_estimate']);
        $this->assertSame('1.000000000000000003', $result['estimate_amount']);
        $this->assertSame('1000000000000000003', $result['estimate_minor']);
        $this->assertSame('authenticated_revision_binding', $result['fx']['evidence_integrity']);
        $this->assertFalse($result['qualified']);
        $this->assertFalse($result['posting_authority']);
        $this->travelTo(new DateTimeImmutable('2051-03-02T10:00:00Z'));
        $fx->record($owner, $source, 'CAD', 'JPY', '2051-03-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($result, $valuation->positionPreview($owner, $asset->id, 'CAD', 'JPY', 18, '2051-03-01', $cutoff, $qty, $quote, $rate['revision_id'], 0));
        $later = $valuation->positionPreview($owner, $asset->id, 'CAD', 'JPY', 18, '2051-03-01', new DateTimeImmutable('2051-03-02T12:00:00Z'), $qty, $quote, $rate['revision_id'], 0);
        $this->assertNull($later['estimate_amount']);
        $this->assertSame(['fx'], $later['missing']);
        $this->assertSame('0.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    private function rejectSql(callable $write): void
    {
        try {
            \Illuminate\Support\Facades\DB::transaction($write);
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
            return;
        }
        $this->fail('Invalid direct FX write accepted.');
    }
}
