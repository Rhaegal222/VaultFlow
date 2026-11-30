<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StatementImportApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '17.00']);
    }

    private function document(User $owner, string $start = '01/01/2040', string $end = '31/03/2040', bool $confirm = true): string
    {
        Sanctum::actingAs($owner, ['*']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 11,00\nSaldo finale: 9,00\nTotale entrate: 0,00\nTotale uscite: 2,00\n02/02/2040|02/02/2040|Synthetic repeated debit|1,00|\n02/02/2040|02/02/2040|Synthetic repeated debit|1,00|";
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('statement.txt', $text)])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk();
        if ($confirm) {
            $this->postJson('/api/v1/documents/'.$id.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        }

        return $id;
    }

    public function test_reviewed_broker_dual_date_evidence_survives_import_and_revision(): void
    {
        $this->brokerDualDateRevision(false);
    }

    public function test_changed_broker_value_date_cannot_retain_exact_revision_identity(): void
    {
        $this->brokerDualDateRevision(true);
    }

    private function brokerDualDateRevision(bool $changed): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        Sanctum::actingAs($owner, ['*']);
        $text = "Trade Republic\nStatement\nPeriod: 2047-03-01 - 2047-03-31\nCurrency: EUR\nOpening balance: 12.00\nClosing balance: 15.00\nTotal credits: 4.00\nTotal debits: 1.00\n2047-03-30|2047-04-02|interest|Synthetic credit|4.00|16.00||\n2047-03-31||card_payment|Synthetic debit|-1.00|15.00||";
        $document = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('broker.txt', $text)])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$document.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$document.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $import = new StatementImportApplication();
        $first = $import->import($owner, $document, 1, $asset->id);
        $rows = static fn ($id) => DB::table('statement_import_rows')->where('statement_import_id', $id)->orderBy('source_row')->get();
        $old = $rows($first->id);
        $this->assertCount(2, $old);
        $this->assertSame('2047-03-30', $old[0]->booking_date);
        $this->assertSame('2047-04-02', $old[0]->value_date);
        $this->assertNull($old[1]->value_date);
        $this->assertSame(400, (int) $old[0]->amount_minor);
        $this->assertSame(-100, (int) $old[1]->amount_minor);
        $evidence = json_decode(Crypt::decryptString($old[0]->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('2047-04-02', $evidence['valueDate']);
        $this->assertSame(1, $evidence['page']);
        $this->assertSame(9, $evidence['row']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        if ($changed) {
            // Simulate a corrected parser interpretation of identical immutable bytes.
            // No historical extraction or imported row is edited.
            $parser = new \App\Services\Documents\TradeRepublicStatementParser();
            $corrected = $this->createMock(\App\Contracts\Documents\DocumentParser::class);
            $corrected->method('id')->willReturn($parser->id());
            $corrected->method('version')->willReturn($parser->version());
            $corrected->method('type')->willReturn($parser->type());
            $corrected->method('supports')->willReturn(true);
            $corrected->expects($this->once())->method('parse')->willReturnCallback(
                fn ($input) => $parser->parse(new \App\Data\Documents\PdfExtraction([
                    str_replace('2047-04-02', '2047-04-03', $input->text()),
                ]))
            );
            $processing = new \App\Services\Documents\DocumentProcessingService(
                app(\App\Services\Documents\PopplerPdfExtractor::class),
                app(\App\Services\Documents\DocumentTypeDetector::class),
                new \App\Services\Documents\DocumentParserRegistry([$corrected])
            );
            $processing->process($owner, $document);
        } else {
            app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document);
        }
        app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document, 2, 'confirm');
        $next = $import->import($owner, $document, 2, $asset->id);
        $new = $rows($next->id);
        $this->assertSame($changed ? '2047-04-03' : '2047-04-02', $new[0]->value_date);
        $this->assertNull($new[1]->value_date);
        $review = new \App\Services\Reconciliation\StatementRevisionReview();
        if ($changed) {
            $this->assertSame($old[0]->booking_date, $new[0]->booking_date);
            $this->assertSame((int) $old[0]->amount_minor, (int) $new[0]->amount_minor);
            try {
                $review->record($owner, $next->id, $first->id,
                    [$new[0]->id => $old[0]->id, $new[1]->id => $old[1]->id], [], 'Synthetic changed civil date');
                $this->fail('Changed value date retained exact identity.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('revision', $e->errors());
            }
            $this->assertDatabaseCount('statement_revision_reviews', 0);
            $this->assertDatabaseCount('statement_import_rows', 4);
            $this->assertDatabaseCount('transactions', 0);
            $this->assertSame('2047-04-02', $rows($first->id)[0]->value_date);
            $this->assertSame('not_recorded', $review->status($owner, $next->id)['status']);
            return;
        }
        $receipt = $review->record($owner, $next->id, $first->id,
            [$new[0]->id => $old[0]->id, $new[1]->id => $old[1]->id], [], 'Synthetic same civil dates');
        $this->assertFalse($receipt['identity_promoted']);
        $this->assertFalse($receipt['posting_authority']);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_confirmed_quarter_is_staged_once_and_repeated_rows_are_preserved(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner);
        $service = new StatementImportApplication();
        $first = $service->import($owner, $id, 1, $asset->id);
        $again = $service->import($owner, $id, 1, $asset->id);
        $this->assertFalse($first->replayed);
        $this->assertTrue($again->replayed);
        $this->assertSame($first->id, $again->id);
        $this->assertSame(2, $first->rowCount);
        $this->assertSame('staged', $first->status);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('statement_import_rows', 2);
        $this->assertDatabaseCount('statement_balance_observations', 1);
        $this->assertDatabaseHas('statement_balance_observations', ['statement_import_id' => $first->id, 'closing_minor' => 900]);
        $this->assertDatabaseHas('statement_imports', ['id' => $first->id, 'period_start' => '2040-01-01', 'period_end' => '2040-03-31', 'currency_scale' => 2]);
        $rows = DB::table('statement_import_rows')->orderBy('source_row')->get();
        $this->assertNotSame($rows[0]->source_row, $rows[1]->source_row);
        $this->assertSame(-100, (int) $rows[0]->amount_minor);
        $this->assertStringNotContainsString('Synthetic repeated debit', $rows[0]->encrypted_evidence);
        $this->assertSame('Synthetic repeated debit', json_decode(Crypt::decryptString($rows[0]->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR)['description']);
        $this->assertSame('17.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_overlapping_sources_are_retained_without_claiming_unique_movements(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $first = $this->document($owner);
        $second = $this->document($owner, '01/02/2040', '15/04/2040');
        $service = new StatementImportApplication();
        $service->import($owner, $first, 1, $asset->id);
        $receipt = $service->import($owner, $second, 1, $asset->id);
        $this->assertSame('requires_review', $receipt->status);
        $this->assertDatabaseCount('statement_imports', 2);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_unconfirmed_or_stale_revision_cannot_be_staged(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner, confirm: false);
        $service = new StatementImportApplication();
        foreach ([1, 2] as $revision) {
            try {
                $service->import($owner, $id, $revision, $asset->id);
                $this->fail('Unconfirmed or stale import succeeded.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('statement_imports', 0);
                $this->assertDatabaseCount('statement_import_rows', 0);
            }
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_foreign_account_and_account_rebinding_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $foreign = $this->asset(User::factory()->create());
        $id = $this->document($owner);
        $service = new StatementImportApplication();
        try {
            $service->import($owner, $id, 1, $foreign->id);
            $this->fail('Foreign account import succeeded.');
        } catch (ModelNotFoundException) {
            $this->assertDatabaseCount('statement_imports', 0);
        }
        $service->import($owner, $id, 1, $asset->id);
        try {
            $service->import($owner, $id, 1, $this->asset($owner)->id);
            $this->fail('Account rebinding succeeded.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('statement_imports', 1);
            $this->assertDatabaseCount('statement_import_rows', 2);
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_database_failure_during_row_insert_rolls_back_whole_batch(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner);
        DB::unprepared(<<<'SQL'
            CREATE FUNCTION p2_test_reject_second_row() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF EXISTS (SELECT 1 FROM statement_import_rows WHERE statement_import_id = NEW.statement_import_id) THEN
                    RAISE EXCEPTION 'synthetic write failure';
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER p2_test_reject_second_row BEFORE INSERT ON statement_import_rows
                FOR EACH ROW EXECUTE FUNCTION p2_test_reject_second_row();
            SQL);
        $service = new StatementImportApplication();
        try {
            $service->import($owner, $id, 1, $asset->id);
            $this->fail('Injected row write failure did not occur.');
        } catch (\Illuminate\Database\QueryException) {
            $this->assertDatabaseCount('statement_imports', 0);
            $this->assertDatabaseCount('statement_import_rows', 0);
        } finally {
            DB::unprepared('DROP TRIGGER p2_test_reject_second_row ON statement_import_rows; DROP FUNCTION p2_test_reject_second_row();');
        }
        $receipt = $service->import($owner, $id, 1, $asset->id);
        $this->assertFalse($receipt->replayed);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('statement_import_rows', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('17.00', $asset->refresh()->balance);
    }

    public function test_reviewed_closing_balance_is_current_only_and_does_not_change_account_balance(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner);
        $receipt = (new StatementImportApplication())->import($owner, $id, 1, $asset->id);
        $service = new \App\Services\Reconciliation\ReviewedStatementBalances();
        $this->assertSame([], $service->currentCandidates($owner, $asset->id, '2040-03-30'));
        $rows = $service->currentCandidates($owner, $asset->id, '2040-03-31');
        $this->assertCount(1, $rows);
        $this->assertSame($receipt->id, $rows[0]['statement_import_id']);
        $this->assertSame(900, $rows[0]['amount_minor']);
        $this->assertSame('2040-03-31', $rows[0]['effective_on']);
        $this->assertSame('EUR', $rows[0]['currency']);
        $this->assertSame('owner_declared', $rows[0]['account_binding']);
        $this->assertFalse($rows[0]['qualified']);
        $this->assertNotNull($rows[0]['document_review_id']);
        DB::table('financial_documents')->where('id', $id)->update(['status' => 'pending']);
        $this->assertSame([], $service->currentCandidates($owner, $asset->id, '2040-03-31'));
        $this->assertDatabaseCount('statement_balance_observations', 1);
        $this->assertSame('17.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $this->expectException(ModelNotFoundException::class);
        $service->currentCandidates(User::factory()->create(), $asset->id, '2040-03-31');
    }

    public function test_existing_import_can_capture_missing_balance_only_through_current_validated_replay(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner);
        $service = new StatementImportApplication();
        $first = $service->import($owner, $id, 1, $asset->id);
        // Simulate a legacy batch created before the observation migration.
        DB::table('statement_balance_observations')->where('statement_import_id', $first->id)->delete();
        $this->assertDatabaseCount('statement_balance_observations', 0);
        $this->assertTrue($service->import($owner, $id, 1, $asset->id)->replayed);
        $this->assertDatabaseHas('statement_balance_observations', ['statement_import_id' => $first->id, 'closing_minor' => 900]);
        $this->assertDatabaseCount('statement_import_rows', 2);
    }

    public function test_reviewed_snapshot_preview_does_not_add_overlaps_or_hide_conflicting_closing_balances(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $import = new StatementImportApplication();
        $import->import($owner, $this->document($owner), 1, $asset->id);
        $import->import($owner, $this->document($owner, '01/02/2040', '31/03/2040'), 1, $asset->id);
        $valuation = new \App\Services\Reconciliation\EvidenceValuationService();
        $result = $valuation->reviewedCashPreview($owner, $asset->id, 'EUR', 2, '2040-04-10', 5);
        $this->assertSame('9.00', $result['estimate_amount']);
        $this->assertCount(2, $result['source_observation_ids']);
        $this->assertSame('stale', $result['freshness']);
        $this->assertFalse($result['qualified']);
        $this->assertFalse($result['movement_roll_forward']);
        $this->assertNull($valuation->reviewedCashPreview($owner, $asset->id, 'USD', 2, '2040-04-10', 5)['estimate_amount']);
        // Third independent validated statement on the same closing date,
        // with a different opening/closing balance and fully balanced totals.
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/02/2040 - 31/03/2040\nValuta: EUR\nSaldo iniziale: 12,00\nSaldo finale: 10,00\nTotale entrate: 0,00\nTotale uscite: 2,00\n02/02/2040|02/02/2040|Synthetic other debit|2,00|";
        Sanctum::actingAs($owner, ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('conflicting.txt', $text)])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$id.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $import->import($owner, $id, 1, $asset->id);
        $conflict = $valuation->reviewedCashPreview($owner, $asset->id, 'EUR', 2, '2040-04-10', 5);
        $this->assertSame('requires_review', $conflict['status']);
        $this->assertTrue($conflict['conflicting_closing_balances']);
        $this->assertNull($conflict['estimate_amount']);
        $this->assertCount(3, $conflict['source_observation_ids']);
        $this->assertSame('17.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_orchestrator_reuses_import_and_reports_overlap_without_posting(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->document($owner);
        $workflow = new \App\Services\Reconciliation\StatementReconciliationOrchestrator();
        $first = $workflow->run($owner, $id, 1, $asset->id);
        $this->assertSame('evaluated', $first['status']);
        $this->assertFalse($first['import_replayed']);
        $this->assertSame('complete', $first['coverage']['resolved_evidence']['status']);
        $this->assertCount(1, $first['balance_observation_ids']);
        $this->assertCount(2, $first['transfer_proposals']);
        $this->assertSame('unreconciled', $first['transfer_proposals'][0]['status']);
        $this->assertArrayNotHasKey('encrypted_evidence', $first['transfer_proposals'][0]);
        $again = $workflow->run($owner, $id, 1, $asset->id);
        $this->assertTrue($again['import_replayed']);
        $this->assertSame($first['import_id'], $again['import_id']);
        $second = $workflow->run($owner, $this->document($owner, '01/02/2040', '15/04/2040'), 1, $asset->id);
        $this->assertSame('requires_review', $second['status']);
        $this->assertSame([], $second['transfer_proposals']);
        $this->assertContains($second['import_id'], $second['unresolved_import_ids']);
        $this->assertNull($second['coverage']['posted']);
        $this->assertDatabaseCount('statement_imports', 2);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('17.00', $asset->refresh()->balance);
    }

    public function test_durable_run_replays_and_keeps_historical_result_without_posting(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $document = $this->document($owner);
        $operation = (string) \Illuminate\Support\Str::uuid();
        $runs = new \App\Services\Reconciliation\StatementProcessingRuns();
        $first = $runs->submit($owner, $document, 1, $asset->id, $operation);
        $again = $runs->submit($owner, $document, 1, $asset->id, $operation);
        $this->assertSame($first, $again);
        $this->assertDatabaseCount('statement_processing_runs', 1);
        $this->assertSame('queued', $runs->status($owner, $first)['status']);
        $job = new \App\Jobs\ProcessStatementReconciliation($first);
        $job->handle($runs);
        $job->handle($runs);
        $result = $runs->status($owner, $first);
        $this->assertSame('succeeded', $result['status']);
        $this->assertSame(1, $result['attempts']);
        $this->assertSame('evaluated', $result['historical_result']['status']);
        $this->assertFalse($result['historical_result']['posting_authority']);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->expectException(ModelNotFoundException::class);
        $runs->status(User::factory()->create(), $first);
    }

    public function test_expired_claim_can_resume_and_stale_document_is_permanent(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $document = $this->document($owner);
        $runs = new \App\Services\Reconciliation\StatementProcessingRuns();
        $run = $runs->submit($owner, $document, 1, $asset->id, (string) \Illuminate\Support\Str::uuid());
        DB::table('statement_processing_runs')->where('id', $run)->update([
            'status' => 'running', 'attempts' => 1, 'attempt_token' => (string) \Illuminate\Support\Str::uuid(),
            'lease_until' => now()->subSeconds(5),
        ]);
        (new \App\Jobs\ProcessStatementReconciliation($run))->handle($runs);
        $this->assertSame('succeeded', $runs->status($owner, $run)['status']);
        $this->assertSame(2, $runs->status($owner, $run)['attempts']);
        $stale = $runs->submit($owner, $document, 1, $asset->id, (string) \Illuminate\Support\Str::uuid());
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        (new \App\Jobs\ProcessStatementReconciliation($stale))->handle($runs);
        $this->assertSame('blocked', $runs->status($owner, $stale)['status']);
        $this->assertNull($runs->status($owner, $stale)['historical_result']);
        $exhausted = $runs->submit($owner, $document, 1, $asset->id, (string) \Illuminate\Support\Str::uuid());
        DB::table('statement_processing_runs')->where('id', $exhausted)->update([
            'status' => 'running', 'attempts' => 3, 'attempt_token' => (string) \Illuminate\Support\Str::uuid(),
            'lease_until' => now()->subSeconds(5),
        ]);
        (new \App\Jobs\ProcessStatementReconciliation($exhausted))->handle($runs);
        $this->assertSame('failed', $runs->status($owner, $exhausted)['status']);
        $this->assertDatabaseCount('statement_imports', 1);
    }


    public function test_recovery_sweep_redispatches_abandoned_runs_only_and_enforces_cooldown(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $document = $this->document($owner);
        $runs = new \App\Services\Reconciliation\StatementProcessingRuns();
        $ids = [];
        for ($i = 0; $i < 4; $i++) {
            $ids[] = $runs->submit($owner, $document, 1, $asset->id, (string) \Illuminate\Support\Str::uuid());
        }
        [$queued, $expired, $live, $exhausted] = $ids;
        DB::table('statement_processing_runs')->where('id', $queued)->update(['created_at' => now()->subMinutes(4)]);
        foreach ([$expired, $live, $exhausted] as $id) {
            DB::table('statement_processing_runs')->where('id', $id)->update([
                'status' => 'running', 'attempts' => $id === $exhausted ? 3 : 1,
                'attempt_token' => (string) \Illuminate\Support\Str::uuid(),
                'lease_until' => $id === $live ? now()->addSeconds(45) : now()->subSeconds(5),
            ]);
        }
        \Illuminate\Support\Facades\Queue::fake();
        $recovery = new \App\Services\Reconciliation\RecoverStatementProcessingRuns();
        $this->assertSame(['redispatched' => 2, 'exhausted' => 1, 'dispatch_failed' => 0], $recovery->recover());
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\ProcessStatementReconciliation::class, 2);
        $this->assertSame('running', $runs->status($owner, $live)['status']);
        $this->assertSame('failed', $runs->status($owner, $exhausted)['status']);
        $this->assertSame('queued', $runs->status($owner, $expired)['status']);
        $this->assertSame(1, $runs->status($owner, $expired)['attempts']);
        $this->assertSame(['redispatched' => 0, 'exhausted' => 0, 'dispatch_failed' => 0], $recovery->recover());
        (new \App\Jobs\ProcessStatementReconciliation($expired))->handle($runs);
        $this->assertSame('succeeded', $runs->status($owner, $expired)['status']);
        $this->assertSame(2, $runs->status($owner, $expired)['attempts']);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('transactions', 0);
    }


    public function test_revision_dependency_inventory_follows_transitive_historical_overlap_without_promoting_identity(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $import = new StatementImportApplication();
        $document = $this->document($owner);
        $first = $import->import($owner, $document, 1, $asset->id);
        $second = $import->import($owner, $this->document($owner, '01/02/2040', '15/04/2040'), 1, $asset->id);
        $third = $import->import($owner, $this->document($owner, '15/01/2040', '30/04/2040'), 1, $asset->id);
        $rows = static fn ($id) => DB::table('statement_import_rows')->where('statement_import_id', $id)
            ->orderBy('source_row')->pluck('id')->all();
        $old = $rows($first->id);
        $middle = $rows($second->id);
        $last = $rows($third->id);
        $overlap = new \App\Services\Reconciliation\StatementOverlapReview();
        $overlap->review($owner, $second->id, array_combine($middle, $old), 'Synthetic first overlap');
        $overlap->review($owner, $third->id, array_combine($last, $middle), 'Synthetic transitive overlap');
        $review = new \App\Services\Reconciliation\StatementRevisionReview();
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document);
        app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document, 2, 'confirm');
        $next = $import->import($owner, $document, 2, $asset->id);
        $review->record($owner, $next->id, $first->id, array_combine($rows($next->id), $old), [], 'Synthetic correspondence');
        $result = $review->activationPrerequisites($owner, $next->id);
        $this->assertSame(2, $result['direct_overlap_dependencies']);
        $this->assertSame('inspected', $result['historical_dependencies']['status']);
        $this->assertSame(4, $result['historical_dependencies']['affected_imports']);
        $this->assertSame(8, $result['historical_dependencies']['affected_rows']);
        $this->assertSame(1, $result['historical_dependencies']['stale_imports']);
        $this->assertSame(0, $result['historical_dependencies']['historical_transfer_pairs']);
        $this->assertSame(0, $result['historical_dependencies']['unreviewed_prior_revisions']);
        $this->assertFalse($result['activation_allowed']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document);
        app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document, 3, 'confirm');
        $latest = $import->import($owner, $document, 3, $asset->id);
        $review->record($owner, $latest->id, $next->id, array_combine($rows($latest->id), $rows($next->id)), [], 'Synthetic next correspondence');
        $result = $review->activationPrerequisites($owner, $latest->id);
        $this->assertSame(0, $result['direct_overlap_dependencies']);
        $this->assertSame(5, $result['historical_dependencies']['affected_imports']);
        $this->assertSame(10, $result['historical_dependencies']['affected_rows']);
        $this->assertSame(3, $result['historical_dependencies']['revision_imports']);
        $this->assertSame(2, $result['historical_dependencies']['authenticated_revision_receipts']);
        $this->assertSame(0, $result['historical_dependencies']['uncaptured_transfer_snapshots']);
        $this->assertSame(2, $result['historical_dependencies']['stale_imports']);
        $this->assertFalse($result['posting_authority']);
        $this->assertNull($result['historical_dependencies']['posting_consumption']);
        $this->assertSame([], (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner)['movements']);
        $this->assertDatabaseCount('statement_revision_reviews', 2);
        $this->assertDatabaseCount('statement_overlap_reviews', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reprocessed_statement_requires_explicit_revision_review_without_identity_promotion(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $document = $this->document($owner);
        $import = new StatementImportApplication();
        $first = $import->import($owner, $document, 1, $asset->id);
        $old = DB::table('statement_import_rows')->where('statement_import_id', $first->id)->orderBy('source_row')->pluck('id')->all();
        // Simulate the permitted validated -> pending transition; use actual P1
        // extraction and confirmation services for the next revision.
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document);
        app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document, 2, 'confirm');
        $next = $import->import($owner, $document, 2, $asset->id);
        $this->assertSame('requires_review', $next->status);
        $new = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->orderBy('source_row')->pluck('id')->all();
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $current = $projection->forOwner($owner);
        $this->assertSame([$next->id], $current['unresolved_import_ids']);
        $this->assertTrue($current['imports'][$next->id]['requires_revision_review']);
        $this->assertSame([], $current['movements']);
        try {
            (new \App\Services\Reconciliation\StatementOverlapReview())->review($owner, $next->id,
                [$new[0] => null, $new[1] => null], 'Synthetic incorrect ordinary overlap');
            $this->fail('Revision bypassed through ordinary overlap.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('statement_overlap_reviews', 0);
        }
        $service = new \App\Services\Reconciliation\StatementRevisionReview();
        $mapping = [$new[0] => $old[0], $new[1] => $old[1]];
        foreach ([
            [$new[0] => $old[0], $new[1] => $old[0]],
            [$new[0] => $old[0]],
            [$new[0] => $old[0], $new[1] => null],
        ] as $invalid) {
            try {
                $service->record($owner, $next->id, $first->id, $invalid, [], 'Synthetic incomplete mapping');
                $this->fail('Invalid revision correspondence accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('statement_revision_reviews', 0);
            }
        }
        $pending = $service->activationPrerequisites($owner, $next->id);
        $this->assertContains('correspondence_not_recorded', $pending['blockers']);
        $this->assertFalse($pending['activation_allowed']);
        $receipt = $service->record($owner, $next->id, $first->id, $mapping, [], 'Synthetic reviewed correspondence');
        $this->assertFalse($receipt['identity_promoted']);
        $this->assertFalse($receipt['posting_authority']);
        $this->assertFalse($receipt['replayed']);
        $again = $service->record($owner, $next->id, $first->id, array_reverse($mapping, true), [], 'Synthetic reviewed correspondence');
        $this->assertSame($receipt['id'], $again['id']);
        $this->assertTrue($again['replayed']);
        $prerequisites = $service->activationPrerequisites($owner, $next->id);
        $this->assertSame('statement_revision_prerequisites_v1', $prerequisites['contract']);
        $this->assertSame(['retained_exact' => 2, 'new_unmatched' => 0, 'retired_unmatched' => 0,
            'previous_revision' => 1, 'current_revision' => 2], $prerequisites['correspondence']);
        $this->assertSame(0, $prerequisites['direct_overlap_dependencies']);
        $this->assertSame($receipt['id'], $prerequisites['review_id']);
        $this->assertFalse($prerequisites['activation_allowed']);
        $this->assertFalse($prerequisites['posting_authority']);
        $this->assertContains('owner_policy_required', $prerequisites['blockers']);
        $this->assertSame($prerequisites, $service->activationPrerequisites($owner, $next->id));
        $scope = $service->consumptionScope($owner, $next->id);
        $this->assertNotNull($scope);
        $ids = [...$old, ...$new];
        sort($ids, SORT_STRING);
        $this->assertSame($ids, $scope['source_row_ids']);
        $this->assertSame(2, $scope['current_revision']);
        $this->assertSame($receipt['id'], $scope['review_id']);
        $basis = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->whereIn('r.id', $ids)->orderBy('r.id')->get(['r.id', 'i.id as import_id', 'i.document_extraction_id'])
            ->mapWithKeys(fn ($row) => [$row->id => [$row->import_id, $row->document_extraction_id]])->all();
        $this->assertSame(hash('sha256', json_encode([1, (int) $owner->id, $asset->id, $next->id,
            $scope['current_extraction_id'], $receipt['id'], $basis], JSON_THROW_ON_ERROR)), $scope['scope_digest']);
        $dependencies = new \App\Services\Reconciliation\StatementRevisionDependencies();
        $this->assertSame([$document], $dependencies->jointDocumentScope($owner));
        // Inspect the actual query sequence, not a mock of the scope provider.
        DB::enableQueryLog();
        try {
            $this->assertSame($scope, $service->withVerifiedConsumptionScope($owner, $next->id,
                $scope['current_extraction_id'], $scope['graph_fingerprint'], function (array $verified): array {
                    $this->assertGreaterThan(0, DB::transactionLevel());
                    $queries = array_column(DB::getQueryLog(), 'query');
                    $union = $documentLock = $ownerLock = $recheck = null;
                    foreach ($queries as $index => $sql) {
                        $sql = strtolower($sql);
                        if (str_contains($sql, 'salary_payroll_links') && str_contains($sql, 'union')) {
                            if ($union === null) {
                                $union = $index;
                            } elseif ($ownerLock !== null && $index > $ownerLock) {
                                $recheck ??= $index;
                            }
                        }
                        if (str_contains($sql, '"financial_documents"') && str_contains($sql, 'for update')) {
                            $documentLock ??= $index;
                        }
                        if (str_contains($sql, '"users"') && str_contains($sql, 'for update')) {
                            $ownerLock ??= $index;
                        }
                    }
                    $this->assertNotNull($union);
                    $this->assertNotNull($documentLock);
                    $this->assertNotNull($ownerLock);
                    $this->assertNotNull($recheck);
                    $this->assertLessThan($documentLock, $union);
                    $this->assertLessThan($ownerLock, $documentLock);
                    $this->assertGreaterThan($ownerLock, $recheck);
                    return $verified;
                }));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
        $this->assertNull($scope['posting_consumption']);
        $this->assertFalse($scope['activation_authority']);
        foreach ([
            fn () => $service->withVerifiedConsumptionScope($owner, $next->id, $scope['current_extraction_id'],
                str_repeat('0', 64), fn () => $this->fail('Invalid fingerprint accepted.')),
            fn () => $service->withVerifiedConsumptionScope($owner, $next->id, (string) \Illuminate\Support\Str::uuid(),
                $scope['graph_fingerprint'], fn () => $this->fail('Wrong extraction accepted.')),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid scope accepted.');
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertDatabaseCount('statement_revision_reviews', 1);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $this->assertDatabaseCount('statement_balance_observations', 2);
        $this->assertSame([$next->id], $projection->forOwner($owner)['unresolved_import_ids']);
        $this->assertSame([], $projection->forOwner($owner)['movements']);
        $this->assertSame('17.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $stale = $service->activationPrerequisites($owner, $next->id);
        $this->assertContains('stale_or_unconfirmed_revision', $stale['blockers']);
        $this->assertNull($stale['correspondence']);
        $this->assertNull($service->consumptionScope($owner, $next->id));
        $this->assertFalse($stale['activation_allowed']);
        $this->assertSame($receipt['id'], $service->status($owner, $next->id)['id']);
        $this->expectException(ValidationException::class);
        $service->record(User::factory()->create(), $next->id, $first->id, $mapping, [], 'Synthetic foreign review');
    }
}
