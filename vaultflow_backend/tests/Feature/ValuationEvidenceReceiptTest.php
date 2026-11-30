<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ValuationEvidenceReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_receipt_retains_original_exact_position_after_same_instant_corrections(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt asset', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $this->travelTo(new DateTimeImmutable('2052-02-02T10:00:00Z'));
        $policies = new ObservationSelectionPolicyRegistry();
        $qty = $policies->record($owner, 'quantity', 3, 1, 5, true, 0, 'Synthetic policy')['id'];
        $quote = $policies->record($owner, 'quote', 3, 1, 5, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $source = (string) Str::uuid();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2052-02-01', '3', 0, 'Synthetic quantity');
        $price = $registry->record($owner, $asset->id, $source, 'quote', 'manual', 'CAD', '2052-02-01', '2.125', 0, 'Synthetic quote');
        $fxSource = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $rate = $fx->record($owner, $fxSource, 'CAD', 'JPY', '2052-02-01', '2', 0, 'Synthetic rate');
        $input = ['asset_id' => $asset->id, 'basis' => 'position', 'source_currency' => 'CAD', 'report_currency' => 'JPY',
            'currency_scale' => 2, 'effective_cutoff' => '2052-02-02', 'knowledge_cutoff' => '2052-02-02T10:00:00+00:00',
            'quantity_policy_id' => $qty, 'quote_policy_id' => $quote, 'fx_revision_id' => $rate['revision_id'], 'fx_max_age_days' => 0,
            'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation';
        $this->postJson($base.'/valuation-preview', $input)->assertOk()->assertJsonPath('data.estimate_amount', '12.75')
            ->assertJsonMissingPath('data.capture_evidence');
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $response = $this->postJson($base.'/valuation-receipts', $input)->assertOk()
            ->assertJsonPath('data.replayed', false)->assertJsonPath('data.result.estimate_amount', '12.75')
            ->assertJsonPath('data.result.freshness', 'stale')->assertJsonPath('data.inputs.quote.selected.revision_id', $price['revision_id'])
            ->assertJsonPath('data.inputs.quote.selected.value', '2.125')->assertJsonPath('data.inputs.quantity.selected.value', '3')
            ->assertJsonPath('data.result.fx.rate', '2')->assertJsonPath('data.inputs.quote.policy.max_age_days', 5)
            ->assertJsonPath('data.qualified', false)->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $id = $response->json('data.id');
        $path = $base.'/valuation-receipts/'.$id;
        $original = $this->getJson($path)->assertOk()->json('data');
        $registry->record($owner, $asset->id, $source, 'quote', 'manual', 'CAD', '2052-02-01', '4', 1, 'Synthetic correction');
        $fx->record($owner, $fxSource, 'CAD', 'JPY', '2052-02-01', null, 1, 'Synthetic withdrawal', true);
        $this->postJson($base.'/valuation-preview', $input)->assertOk()->assertJsonPath('data.estimate_amount', null);
        $this->assertSame($original, $this->getJson($path)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $this->postJson($base.'/valuation-receipts', array_replace($input,
            ['knowledge_cutoff' => '2052-02-02T11:00:00+01:00']))->assertOk()->json('data'));
        $this->postJson($base.'/valuation-receipts', array_replace($input, ['currency_scale' => 3]))->assertUnprocessable();
        $unknown = $this->postJson($base.'/valuation-receipts', array_replace($input, ['command_id' => (string) Str::uuid()]))
            ->assertOk()->assertJsonPath('data.result.status', 'unknown')->assertJsonPath('data.result.estimate_amount', null)
            ->assertJsonPath('data.result.missing', ['fx']);
        $this->assertNotSame($id, $unknown->json('data.id'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 2);
        foreach ([
            fn () => DB::table('valuation_evidence_receipts')->where('id', $id)->update(['encrypted_evidence' => 'Synthetic rewrite']),
            fn () => DB::table('valuation_evidence_receipts')->where('id', $id)->delete(),
        ] as $write) {
            try {
                DB::transaction($write);
                $this->fail('Immutable receipt mutation accepted.');
            } catch (\Illuminate\Database\QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($path)->assertNotFound();
        $this->postJson($base.'/valuation-receipts', $input)->assertUnprocessable();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path)->assertForbidden();
        $this->postJson($base.'/valuation-receipts', $input)->assertForbidden();
        $this->assertSame('0.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $owner->delete();
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->travelBack();
    }

    public function test_reviewed_closing_receipt_deduplicates_equal_balances_and_retains_conflict_and_missing_states(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic document receipt asset', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/valuation-receipts';
        $request = ['asset_id' => $asset->id, 'report_currency' => 'EUR', 'currency_scale' => 2,
            'effective_cutoff' => '2014-11-30', 'max_age_days' => 3];
        $capture = fn (array $changes = []) => $this->postJson($base.'/reviewed-cash',
            array_replace($request, ['command_id' => (string) Str::uuid()], $changes));
        $missing = $capture()->assertOk()->assertJsonPath('data.result.status', 'unknown')
            ->assertJsonPath('data.result.missing', ['reviewed_cash_balance'])
            ->assertJsonPath('data.result.estimate_amount', null);
        $this->assertSame(0, $missing->json('data.inputs.reviewed_cash_balance.candidate_count'));
        $stage = function (string $period, string $opening, string $closing, string $description) use ($owner, $asset): string {
            $text = "BancoPosta\nEstratto conto\nPeriodo: $period\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: 0,00\nTotale uscite: 4,21\n14/11/2014|14/11/2014|$description|4,21|";
            $doc = app(\App\Services\Documents\DocumentIngestionService::class)->ingest($owner,
                \Illuminate\Http\UploadedFile::fake()->createWithContent('historical.txt', $text));
            app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $doc->id);
            app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
            (new \App\Services\Reconciliation\StatementImportApplication())->import($owner, $doc->id, 1, $asset->id);
            return $doc->id;
        };
        $a = $stage('01/11/2014 - 30/11/2014', '4,21', '0,00', 'Synthetic debit A');
        $b = $stage('10/11/2014 - 30/11/2014', '4,21', '0,00', 'Synthetic debit B');
        $key = (string) Str::uuid();
        $zero = $capture(['command_id' => $key])->assertOk()
            ->assertJsonPath('data.algorithm', 'reviewed_closing_v1')
            ->assertJsonPath('data.result.status', 'estimate')->assertJsonPath('data.result.estimate_amount', '0.00')
            ->assertJsonPath('data.result.estimate_minor', '0')->assertJsonPath('data.result.snapshot_count', 2)
            ->assertJsonPath('data.result.historical_replay', false)->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $zero->headers->get('Cache-Control'));
        $id = $zero->json('data.id');
        $original = $this->getJson($base.'/'.$id)->assertOk()->json('data');
        $c = $stage('12/11/2014 - 30/11/2014', '11,54', '7,33', 'Synthetic conflicting closing');
        $capture()->assertOk()->assertJsonPath('data.result.status', 'requires_review')
            ->assertJsonPath('data.result.conflicting_closing_balances', true)
            ->assertJsonPath('data.result.estimate_amount', null)->assertJsonPath('data.result.snapshot_count', 3);
        $capture(['report_currency' => 'CAD'])->assertOk()->assertJsonPath('data.result.missing', ['fx'])
            ->assertJsonPath('data.result.estimate_amount', null);
        DB::table('financial_documents')->whereIn('id', [$a, $b, $c])->update(['status' => 'pending']);
        $capture()->assertOk()->assertJsonPath('data.result.status', 'unknown');
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $capture(['command_id' => $key])->assertOk()->json('data'));
        $capture(['command_id' => $key, 'max_age_days' => 4])->assertUnprocessable();
        $capture(['knowledge_cutoff' => '2014-11-30T12:00:00+00:00'])->assertUnprocessable();
        $this->assertDatabaseCount('valuation_evidence_receipts', 5);
        $migration = require database_path('migrations/2026_11_29_203300_create_valuation_evidence_receipts.php');
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        try {
            DB::transaction(fn () => $migration->down());
            $this->fail('Populated receipt rollback accepted.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Valuation receipt evidence requires review before rollback.', $e->getMessage());
        }
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        // Insert an otherwise well-shaped receipt copied from an existing one.
        // Authenticated identity binding must reject the copied payload.
        $row = (array) DB::table('valuation_evidence_receipts')->where('id', $id)->first();
        $forged = (string) Str::uuid();
        DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
            'id' => $forged, 'command_id' => (string) Str::uuid(),
        ]));
        $this->getJson($base.'/'.$forged)->assertUnprocessable();
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('0.00', $asset->refresh()->balance);
    }

    public function test_declared_cash_receipt_keeps_unknown_zero_and_signed_estimates_distinct(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic signed receipt', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $this->travelTo(new DateTimeImmutable('2053-02-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 2, 1, 5, true, 0, 'Synthetic policy')['id'];
        $input = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'EUR', 'report_currency' => 'EUR',
            'currency_scale' => 2, 'effective_cutoff' => '2053-02-02', 'knowledge_cutoff' => '2053-02-02T10:00:00+00:00', 'cash_policy_id' => $policy];
        $service = new \App\Services\Reconciliation\ValuationEvidenceReceipt();
        $unknown = $service->record($owner, (string) Str::uuid(), $input);
        $this->assertNull($unknown['result']['estimate_amount']);
        $this->assertSame(['cash_balance'], $unknown['result']['missing']);
        $registry = new ObservationRegistry();
        $source = (string) Str::uuid();
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2053-02-02', '0', 0, 'Synthetic zero');
        $zero = $service->record($owner, (string) Str::uuid(), $input);
        $this->assertSame('0.00', $zero['result']['estimate_amount']);
        $registry->record($owner, $asset->id, $source, 'cash_balance', 'manual', 'EUR', '2053-02-02', '-2.345', 1, 'Synthetic negative');
        $signed = $service->record($owner, (string) Str::uuid(), $input);
        $this->assertSame('-2.34', $signed['result']['estimate_amount']);
        $this->assertSame('-234', $signed['result']['estimate_minor']);
        $this->assertSame('0.00', $service->read($owner, $zero['id'])['result']['estimate_amount']);
        $this->assertNull($service->read($owner, $unknown['id'])['result']['estimate_amount']);
        $this->assertDatabaseCount('valuation_evidence_receipts', 3);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
