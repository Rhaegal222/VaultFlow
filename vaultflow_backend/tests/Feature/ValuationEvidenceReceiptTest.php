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
use Illuminate\Support\Facades\Crypt;
use App\Services\Reconciliation\ValuationEvidenceReceipt;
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

        // Matching authenticated digests and arithmetic do not establish valid document lineage.
        $payload = json_decode(Crypt::decryptString($row['encrypted_evidence']), true, 512, JSON_THROW_ON_ERROR);
        foreach ([
            'document_review_id' => 'invalid-identity', 'provenance' => 'manual', 'basis' => 'historical_replay',
            'known_at' => '2099-01-01T00:00:00+00:00', 'document_reviewed_at' => '2099-01-01T00:00:00+00:00',
            'ingestion_status' => 'posted',
        ] as $field => $value) {
            $bad = $payload;
            $bad['id'] = (string) Str::uuid();
            $bad['command_id'] = (string) Str::uuid();
            $bad['evidence'][0][$field] = $value;
            $bad['result']['snapshots'][0][$field] = $value;
            $plain = json_encode($bad, JSON_THROW_ON_ERROR);
            DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
                'id' => $bad['id'], 'command_id' => $bad['command_id'],
                'encrypted_evidence' => Crypt::encryptString($plain), 'evidence_digest' => hash('sha256', $plain),
            ]));
            $this->getJson($base.'/'.$bad['id'])->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
            try {
                (new ValuationEvidenceReceipt())->recordReviewed($owner, $bad['command_id'], $request);
                $this->fail('Malformed reviewed lineage replayed.');
            } catch (\Illuminate\Validation\ValidationException $error) {
                $this->assertArrayHasKey('valuation_receipt', $error->errors());
            }
        }
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], (new ValuationEvidenceReceipt())->recordReviewed($owner, $key, $request));
        $this->assertDatabaseCount('valuation_evidence_receipts', 12);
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

    public function test_receipt_read_and_replay_reject_oversized_envelopes_without_replacing_history(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt bound', 'type' => 'LIQUIDITY']);
        $this->travelTo(new DateTimeImmutable('2056-03-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 3, 1, 7, true, 0,
            'Synthetic receipt policy')['id'];
        (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'EUR',
            '2056-03-01', '17', 0, 'Synthetic receipt amount');
        $input = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'EUR', 'report_currency' => 'EUR',
            'currency_scale' => 2, 'effective_cutoff' => '2056-03-02', 'knowledge_cutoff' => '2056-03-02T10:00:00+00:00',
            'cash_policy_id' => $policy, 'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/valuation-receipts';
        $original = $this->postJson($base, $input)->assertOk()->json('data');
        $id = $original['id'];
        $retained = $this->getJson($base.'/'.$id)->assertOk()->json('data');
        $row = (array) DB::table('valuation_evidence_receipts')->where('id', $id)->first();
        $payload = json_decode(Crypt::decryptString($row['encrypted_evidence']), true, 512, JSON_THROW_ON_ERROR);

        // Independent synthetic receipt, with matching authenticated identity/digests,
        // whose plaintext is one byte over the pre-existing capture limit.
        $overId = (string) Str::uuid();
        $overCommand = (string) Str::uuid();
        $payload['id'] = $overId;
        $payload['command_id'] = $overCommand;
        $payload['padding'] = '';
        $size = strlen(json_encode($payload, JSON_THROW_ON_ERROR));
        $payload['padding'] = str_repeat('x', 16000001 - $size);
        $plain = json_encode($payload, JSON_THROW_ON_ERROR);
        $this->assertSame(16000001, strlen($plain));
        $encrypted = Crypt::encryptString($plain);
        // Same CBC block size at 16,000,000 and 16,000,001 plaintext bytes:
        // the ciphertext guard alone cannot replace the plaintext guard.
        $this->assertSame(28444644, strlen($encrypted));
        DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
            'id' => $overId, 'command_id' => $overCommand, 'encrypted_evidence' => $encrypted,
            'evidence_digest' => hash('sha256', $plain),
        ]));
        unset($payload, $plain, $encrypted);
        $this->getJson($base.'/'.$overId)->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        $this->postJson($base, array_replace($input, ['command_id' => $overCommand]))
            ->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');

        // Noncanonical over-limit stored envelope, with immutable DB guards active.
        $largeId = (string) Str::uuid();
        $largeCommand = (string) Str::uuid();
        DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
            'id' => $largeId, 'command_id' => $largeCommand,
            'encrypted_evidence' => str_repeat('x', 28444645),
        ]));
        $service = new ValuationEvidenceReceipt();
        $method = new \ReflectionMethod($service, 'boundedRow');
        $projected = $method->invoke($service, DB::table('valuation_evidence_receipts')->where('id', $largeId));
        $this->assertNull($projected->encrypted_evidence);
        $this->assertSame($row['evidence_digest'], $projected->evidence_digest);
        $denied = $this->getJson($base.'/'.$largeId)->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        $this->assertStringContainsString('no-store', $denied->headers->get('Cache-Control'));
        $this->postJson($base, array_replace($input, ['command_id' => $largeCommand]))
            ->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        $this->assertSame($retained, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($retained + ['replayed' => true], $this->postJson($base, $input)->assertOk()->json('data'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 3);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_receipt_timestamp_offsets_are_bounded_without_losing_equivalent_instants(): void
    {
        $service = new ValuationEvidenceReceipt();
        $method = new \ReflectionMethod($service, 'receiptInstant');
        foreach (['2058-02-28T10:00:00.123456Z', '2058-02-28 10:00:00.123456+00',
            '2058-02-28T11:30:00.123456+01:30', '2058-02-27T23:00:00.123456-11:00'] as $valid) {
            $this->assertSame('2058-02-28T10:00:00.123456+00:00',
                $method->invoke($service, $valid)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.uP'));
        }
        foreach (['2058-02-28T10:00:00+16:00', '2058-02-28T10:00:00-99',
            '2058-02-28T10:00:00+01:60', '2058-02-28T10:00:00-00:99',
            '2058-02-29T10:00:00Z', '2058-02-28T24:00:00Z'] as $invalid) {
            try {
                $method->invoke($service, $invalid);
                $this->fail('Invalid retained timestamp accepted.');
            } catch (\Illuminate\Validation\ValidationException $error) {
                $this->assertArrayHasKey('valuation_receipt', $error->errors());
            }
        }
    }

    public function test_retained_selection_reproduces_order_winner_and_complete_exact_conflicts(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic selection receipt', 'type' => 'LIQUIDITY']);
        $this->travelTo(new DateTimeImmutable('2061-04-04T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 8, 2, 5, true, 0,
            'Synthetic selection policy')['id'];
        $registry = new ObservationRegistry();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'CAD',
            '2061-04-03', '19.000000000000000001', 0, 'Synthetic winner');
        $this->travel(1)->seconds();
        $winner = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'CAD',
            '2061-04-03', '19', 0, 'Synthetic latest winner');
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'estimate', 'CAD',
            '2061-04-03', '19', 0, 'Synthetic lower rank');
        $input = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'CAD', 'report_currency' => 'CAD',
            'currency_scale' => 2, 'effective_cutoff' => '2061-04-04', 'knowledge_cutoff' => '2061-04-04T10:00:01+00:00',
            'cash_policy_id' => $policy, 'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/valuation-receipts';
        $id = $this->postJson($base, $input)->assertOk()
            ->assertJsonPath('data.inputs.cash_balance.selected.revision_id', $winner['revision_id'])
            ->assertJsonCount(1, 'data.result.discrepancies')->json('data.id');
        $original = $this->getJson($base.'/'.$id)->assertOk()->json('data');
        $row = (array) DB::table('valuation_evidence_receipts')->where('id', $id)->first();
        $payload = json_decode(Crypt::decryptString($row['encrypted_evidence']), true, 512, JSON_THROW_ON_ERROR);
        $mutations = [
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'] = array_reverse($p['evidence']['cash_balance']['selection']['candidates']);
            },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['discrepancies'] = [];
                $p['result']['discrepancies'] = [];
            },
            function (array &$p): void {
                $selection = &$p['evidence']['cash_balance']['selection'];
                $selection['discrepancies'][0]['acknowledged'] = true;
                $p['result']['discrepancies'][0]['acknowledged'] = true;
            },
            function (array &$p): void {
                $selection = &$p['evidence']['cash_balance']['selection'];
                $selection['discrepancies'][0]['other_revision_id'] = $selection['candidates'][2]['revision_id'];
                $p['result']['discrepancies'][0]['other_revision_id'] = $selection['candidates'][2]['revision_id'];
            },
        ];
        foreach ($mutations as $mutate) {
            $bad = $payload;
            $bad['id'] = (string) Str::uuid();
            $bad['command_id'] = (string) Str::uuid();
            $mutate($bad);
            $plain = json_encode($bad, JSON_THROW_ON_ERROR);
            DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
                'id' => $bad['id'], 'command_id' => $bad['command_id'],
                'encrypted_evidence' => Crypt::encryptString($plain), 'evidence_digest' => hash('sha256', $plain),
            ]));
            $this->getJson($base.'/'.$bad['id'])->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
            $this->postJson($base, array_replace($input, ['command_id' => $bad['command_id']]))
                ->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        }
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $this->postJson($base, $input)->assertOk()->json('data'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 5);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_retained_pin_requires_valid_interval_and_unpinned_winner(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic pinned receipt', 'type' => 'LIQUIDITY']);
        $this->travelTo(new DateTimeImmutable('2062-06-08T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 8, 2, 5, true, 0,
            'Synthetic pinned policy')['id'];
        $registry = new ObservationRegistry();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'CAD',
            '2062-06-07', '23', 0, 'Synthetic default winner');
        $lower = $registry->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'estimate', 'CAD',
            '2062-06-07', '23', 0, 'Synthetic pinned candidate');
        $pin = (new \App\Services\Reconciliation\ObservationReview())->pin($owner, $asset->id, 'cash_balance', 'CAD', $policy,
            $lower['revision_id'], '2062-06-07', '2062-06-08', 0, 'Synthetic explicit pin');
        $input = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'CAD', 'report_currency' => 'CAD',
            'currency_scale' => 2, 'effective_cutoff' => '2062-06-08', 'knowledge_cutoff' => '2062-06-08T10:00:00+00:00',
            'cash_policy_id' => $policy, 'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/valuation-receipts';
        $id = $this->postJson($base, $input)->assertOk()
            ->assertJsonPath('data.inputs.cash_balance.selected.revision_id', $lower['revision_id'])
            ->assertJsonPath('data.inputs.cash_balance.pin.id', $pin['id'])->json('data.id');
        $original = $this->getJson($base.'/'.$id)->assertOk()->json('data');
        $row = (array) DB::table('valuation_evidence_receipts')->where('id', $id)->first();
        $payload = json_decode(Crypt::decryptString($row['encrypted_evidence']), true, 512, JSON_THROW_ON_ERROR);
        $mutations = [
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['pin'] = null;
                $p['result']['components']['cash_balance']['pin_id'] = null;
            },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['pin']['version'] = 0; },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['pin']['valid_through'] = '2062-06-07'; },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['pin']['valid_from'] = '2062-06-08'; $p['evidence']['cash_balance']['selection']['pin']['valid_through'] = '2062-06-07'; },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['pin']['valid_from'] = '2062-06-06'; },
        ];
        foreach ($mutations as $mutate) {
            $bad = $payload;
            $bad['id'] = (string) Str::uuid();
            $bad['command_id'] = (string) Str::uuid();
            $mutate($bad);
            $plain = json_encode($bad, JSON_THROW_ON_ERROR);
            DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
                'id' => $bad['id'], 'command_id' => $bad['command_id'],
                'encrypted_evidence' => Crypt::encryptString($plain), 'evidence_digest' => hash('sha256', $plain),
            ]));
            $this->getJson($base.'/'.$bad['id'])->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
            $this->postJson($base, array_replace($input, ['command_id' => $bad['command_id']]))
                ->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        }
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $this->postJson($base, $input)->assertOk()->json('data'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 6);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }

    public function test_declared_receipt_rejects_semantic_mismatch_despite_matching_digests(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt semantics', 'type' => 'LIQUIDITY']);
        $this->travelTo(new DateTimeImmutable('2057-03-02T10:00:00Z'));
        $policy = (new ObservationSelectionPolicyRegistry())->record($owner, 'cash_balance', 3, 1, 7, true, 0,
            'Synthetic semantic policy')['id'];
        (new ObservationRegistry())->record($owner, $asset->id, (string) Str::uuid(), 'cash_balance', 'manual', 'CAD',
            '2057-03-01', '17', 0, 'Synthetic semantic amount');
        $fx = (new FxEvidenceRegistry())->record($owner, (string) Str::uuid(), 'CAD', 'JPY', '2057-03-01',
            '2', 0, 'Synthetic semantic FX')['revision_id'];
        $input = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'CAD', 'report_currency' => 'JPY',
            'currency_scale' => 2, 'effective_cutoff' => '2057-03-02', 'knowledge_cutoff' => '2057-03-02T10:00:00+00:00',
            'cash_policy_id' => $policy, 'fx_revision_id' => $fx, 'fx_max_age_days' => 7, 'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/valuation-receipts';
        $id = $this->postJson($base, $input)->assertOk()->assertJsonPath('data.result.estimate_amount', '34.00')->json('data.id');
        $original = $this->getJson($base.'/'.$id)->assertOk()->json('data');
        $row = (array) DB::table('valuation_evidence_receipts')->where('id', $id)->first();
        $payload = json_decode(Crypt::decryptString($row['encrypted_evidence']), true, 512, JSON_THROW_ON_ERROR);
        $mutations = [
            function (array &$p): void { $p['result']['currency'] = 'EUR'; },
            function (array &$p): void { $p['evidence']['cash_balance']['policy']['version']++; },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['candidates'][0]['currency'] = 'EUR'; },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['selected']['revision_id'] = (string) Str::uuid(); },
            function (array &$p): void { $p['result']['components']['cash_balance']['revision_id'] = (string) Str::uuid(); },
            function (array &$p): void { $p['result']['fx']['base_currency'] = 'JPY'; },
            function (array &$p): void { $p['result']['fx']['revision_id'] = (string) Str::uuid(); },
            function (array &$p): void {
                $p['result']['missing'] = ['cash_balance'];
                $p['result']['status'] = 'unknown';
                $p['result']['unrounded_estimate'] = $p['result']['estimate_amount'] = $p['result']['estimate_minor'] = null;
            },
            function (array &$p): void { $p['evidence']['cash_balance']['selection']['candidates'] = ['invalid']; },
            function (array &$p): void { $p['result']['freshness'] = 'stale'; },
            function (array &$p): void { $p['result']['effective_on'] = '2057-03-02'; },
            function (array &$p): void { $p['result']['fx']['age_days'] = 0; },
            function (array &$p): void { $p['result']['fx']['known_at'] = '2057-03-02T10:00:01+00:00'; },
            function (array &$p): void { $p['result']['fx']['known_at'] = '2057-03-02T10:00:00+01:60'; },
            function (array &$p): void { $p['result']['fx']['state'] = 'withdrawn'; $p['result']['fx']['version'] = 2; },
            function (array &$p): void { $p['result']['fx']['provenance'] = 'provider'; },
            function (array &$p): void { $p['result']['fx']['source_id'] = 'invalid-source'; },
            function (array &$p): void { $p['result']['fx']['evidence_integrity'] = 'verified'; },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'][0]['state'] = 'withdrawn';
                $p['evidence']['cash_balance']['selection']['candidates'][0]['version'] = 2;
                $p['evidence']['cash_balance']['selection']['selected'] = $p['evidence']['cash_balance']['selection']['candidates'][0];
            },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'][0]['provenance'] = 'provider';
                $p['evidence']['cash_balance']['selection']['selected'] = $p['evidence']['cash_balance']['selection']['candidates'][0];
            },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'][0]['unit'] = 'units';
                $p['evidence']['cash_balance']['selection']['selected'] = $p['evidence']['cash_balance']['selection']['candidates'][0];
            },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'][0]['rank'] = 99;
                $p['evidence']['cash_balance']['selection']['selected'] = $p['evidence']['cash_balance']['selection']['candidates'][0];
            },
            function (array &$p): void {
                $duplicate = $p['evidence']['cash_balance']['selection']['candidates'][0];
                $duplicate['revision_id'] = (string) Str::uuid();
                $duplicate['stream_id'] = (string) Str::uuid();
                $p['evidence']['cash_balance']['selection']['candidates'][] = $duplicate;
            },
            function (array &$p): void {
                $p['evidence']['cash_balance']['selection']['candidates'][0]['age_days'] = 0;
                $p['evidence']['cash_balance']['selection']['selected']['age_days'] = 0;
            },
        ];
        foreach ($mutations as $index => $mutate) {
            if ($index > 0 && $index % 9 === 0) {
                $this->travel(61)->seconds();
            }
            $bad = $payload;
            $bad['id'] = (string) Str::uuid();
            $bad['command_id'] = (string) Str::uuid();
            $mutate($bad);
            $plain = json_encode($bad, JSON_THROW_ON_ERROR);
            DB::table('valuation_evidence_receipts')->insert(array_replace($row, [
                'id' => $bad['id'], 'command_id' => $bad['command_id'],
                'encrypted_evidence' => Crypt::encryptString($plain), 'evidence_digest' => hash('sha256', $plain),
            ]));
            $this->getJson($base.'/'.$bad['id'])->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
            $this->postJson($base, array_replace($input, ['command_id' => $bad['command_id']]))
                ->assertUnprocessable()->assertJsonValidationErrors('valuation_receipt');
        }
        // Keep all semantic denials; the next replay needs a fresh production limiter window.
        $this->travel(61)->seconds();
        $this->assertSame($original, $this->getJson($base.'/'.$id)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $this->postJson($base, $input)->assertOk()->json('data'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 25);
        $this->assertDatabaseCount('transactions', 0);
        $this->travelBack();
    }
}
