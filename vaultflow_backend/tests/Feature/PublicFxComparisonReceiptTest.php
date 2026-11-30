<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\PublicFxComparisonReceipt;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class PublicFxComparisonReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_original_comparison_is_immutable_and_replay_does_not_reselect(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt asset', 'type' => 'LIQUIDITY']);
        $source = (string) Str::uuid();
        $capture = (string) Str::uuid();
        $command = (string) Str::uuid();
        $this->travelTo(new DateTimeImmutable('2056-04-04T12:00:00Z'));
        $fx = new FxEvidenceRegistry();
        $rate = $fx->record($owner, $source, 'CHF', 'CAD', '2056-04-01', '1.234567890123456789', 0, 'Synthetic rate');
        $selection = ['status' => 'fresh', 'candidate' => [
            'capture_id' => $capture, 'provider_id' => 'synthetic-fx', 'provider_version' => 'v1',
            'manifest_fingerprint' => hash('sha256', 'synthetic manifest'), 'response_digest' => null,
            'base_currency' => 'CHF', 'quote_currency' => 'CAD', 'rate' => '1.234567890123456789',
            'reference_on' => '2056-04-01', 'delivery' => 'historical', 'effective_at' => null,
            'provider_at' => null, 'published_at' => null, 'acquired_at' => '2056-04-02T10:00:00Z',
            'known_at' => '2056-04-02T11:00:00Z', 'recorded_at' => '2056-04-03T10:00:00Z']];
        $service = new PublicFxComparisonReceipt();
        $record = fn (string $key, array $envelope, string $known = '2056-04-04T12:00:00Z') => $service->record(
            $owner, $key, $asset->id, 'CHF', 'CAD', '2056-04-01', '2056-04-02',
            new DateTimeImmutable($known), new DateTimeImmutable('2056-04-04T12:00:00Z'),
            2, $rate['revision_id'], $capture, $envelope);
        $first = $record($command, $selection);
        $this->assertFalse($first['replayed']);
        $this->assertSame('equal_declared_rate', $first['result']['comparison']);
        $this->assertFalse($first['binding_authority']);
        $this->assertFalse($first['result']['provenance_verified']);
        $this->assertNull($first['current_validity']);
        $original = $service->read($owner, $first['id']);
        $this->assertArrayNotHasKey('selection', $original['request']);
        $this->assertSame($original + ['replayed' => true], $record($command,
            ['candidate' => array_reverse($selection['candidate'], true), 'status' => 'fresh'], '2056-04-04T13:00:00+01:00'));
        $this->travelTo(new DateTimeImmutable('2056-04-05T12:00:00Z'));
        $fx->record($owner, $source, 'CHF', 'CAD', '2056-04-01', null, 1, 'Synthetic withdrawal', true);
        $this->assertSame($original, $service->read($owner, $first['id']));
        $this->assertSame($original + ['replayed' => true], $record($command, $selection));
        $held = $record((string) Str::uuid(), ['status' => 'invalidated'], '2056-04-05T12:00:00Z');
        $this->assertSame('public_reference_invalidated', $held['result']['blocker']);
        $this->assertFalse($held['posting_authority']);
        try {
            $record($command, ['status' => 'invalidated']);
            $this->fail('Conflicting receipt replay accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts', 2);
        }
        try {
            $service->read($other, $first['id']);
            $this->fail('Foreign receipt accepted.');
        } catch (HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        foreach ([
            fn () => DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->update(['encrypted_evidence' => 'Synthetic rewrite']),
            fn () => DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->delete(),
            fn () => DB::statement('TRUNCATE public_fx_comparison_receipts'),
        ] as $write) {
            try {
                DB::transaction($write);
                $this->fail('Immutable receipt mutation accepted.');
            } catch (QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
        $row = (array) DB::table('public_fx_comparison_receipts')->where('id', $first['id'])->first();
        $forged = (string) Str::uuid();
        DB::table('public_fx_comparison_receipts')->insert(array_replace($row, ['id' => $forged, 'command_id' => (string) Str::uuid()]));
        try {
            $service->read($owner, $forged);
            $this->fail('Copied ciphertext accepted as new identity.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('public_fx_comparison_receipts', 3);
        }
        $this->assertDatabaseCount('fx_evidence_revisions', 2);
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->assertDatabaseCount('transactions', 0);
        $owner->delete();
        $this->assertDatabaseCount('public_fx_comparison_receipts', 0);
        $this->travelBack();
    }
}
