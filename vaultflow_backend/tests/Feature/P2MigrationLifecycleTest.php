<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionReview;
use App\Services\Reconciliation\TransferDecisionEvidence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Exercise exact migration methods inside a rolled-back synthetic test transaction. */
final class P2MigrationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private function migration(string $file): Migration
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertGreaterThan(0, DB::transactionLevel());
        return require database_path('migrations/'.$file.'.php');
    }

    private function stage(User $owner, bool $credit): array
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic migration account', 'type' => 'LIQUIDITY']);
        $opening = $credit ? '0,00' : '6,78';
        $closing = $credit ? '6,78' : '0,00';
        $income = $credit ? '6,78' : '0,00';
        $expense = $credit ? '0,00' : '6,78';
        $row = $credit ? '|6,78' : '6,78|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/05/2016 - 31/05/2016\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n11/05/2016|11/05/2016|Synthetic migration evidence|$row";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('migration.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $batch = (new StatementImportApplication())->import($owner, $doc->id, 1, $asset->id);
        return [$asset, $doc->id, $batch->id, DB::table('statement_import_rows')->where('statement_import_id', $batch->id)->value('id')];
    }

    private function refusesDown(Migration $migration, string $message): void
    {
        try {
            DB::transaction(fn () => $migration->down());
        } catch (\RuntimeException $e) {
            $this->assertSame($message, $e->getMessage());
            return;
        }
        $this->fail('Populated evidence rollback was not refused.');
    }

    private function rejectsWrite(callable $write): void
    {
        try {
            DB::transaction($write);
        } catch (QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
            return;
        }
        $this->fail('Restored database guard did not reject mutation.');
    }

    public function test_revision_guard_down_and_reapply_preserve_receipt_and_replace_retained_function(): void
    {
        $guard = $this->migration('2026_11_29_202600_guard_statement_revision_reviews');
        $base = $this->migration('2026_11_29_202500_create_statement_revision_reviews');
        $owner = User::factory()->create();
        [$asset, $doc, $prior, $old] = $this->stage($owner, false);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc);
        app(DocumentReviewService::class)->decide($owner, $doc, 2, 'confirm');
        $next = (new StatementImportApplication())->import($owner, $doc, 2, $asset->id);
        $new = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->value('id');
        $review = new StatementRevisionReview();
        $id = $review->record($owner, $next->id, $prior, [$new => $old], [], 'Synthetic migration correspondence')['id'];
        $original = (array) DB::table('statement_revision_reviews')->where('id', $id)->first();
        $metadata = $review->status($owner, $next->id);
        $function = DB::selectOne("SELECT pg_get_functiondef('p2_guard_statement_revision_review()'::regprocedure) AS definition")->definition;
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

        // DDL is confined to this uncommitted synthetic transaction. The actual
        // base migration must refuse destruction of the populated receipt.
        DB::transaction(function () use ($guard, $base, $id, $original, $function): void {
            $guard->down();
            $this->assertFalse(Schema::hasColumn('statement_revision_reviews', 'user_id'));
            $withoutOwner = $original;
            unset($withoutOwner['user_id']);
            $this->assertEquals($withoutOwner, (array) DB::table('statement_revision_reviews')->where('id', $id)->first());
            $this->refusesDown($base, 'Statement revision evidence requires review before rollback.');
            $this->assertDatabaseCount('statement_revision_reviews', 1);

            // Recreate the exact original standalone function, reproducing the
            // function left behind by a fresh-table reset, not a weakened stub.
            DB::unprepared($function);
            $guard->up();
            $this->assertTrue(Schema::hasColumn('statement_revision_reviews', 'user_id'));
        });

        $this->assertEquals($original, (array) DB::table('statement_revision_reviews')->where('id', $id)->first());
        $this->assertSame($metadata, $review->status($owner, $next->id));
        $this->assertTrue($review->record($owner, $next->id, $prior, [$new => $old], [], 'Synthetic migration correspondence')['replayed']);
        $this->rejectsWrite(fn () => DB::table('statement_revision_reviews')->where('id', $id)->update(['encrypted_evidence' => 'Synthetic rejected rewrite']));
        $this->rejectsWrite(fn () => DB::table('statement_revision_reviews')->where('id', $id)->delete());
        $this->assertDatabaseCount('statement_import_rows', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_snapshot_down_refuses_populated_confirmation_without_schema_or_evidence_loss(): void
    {
        $this->assertPopulatedSnapshotBlocksRollback(false);
    }

    public function test_snapshot_down_refuses_populated_rejection_without_schema_or_evidence_loss(): void
    {
        $this->assertPopulatedSnapshotBlocksRollback(true);
    }

    private function assertPopulatedSnapshotBlocksRollback(bool $rejected): void
    {
        $migration = $this->migration('2026_11_29_202700_capture_transfer_decision_evidence');
        $owner = User::factory()->create();
        [, , , $out] = $this->stage($owner, false);
        [, , , $in] = $this->stage($owner, true);
        $service = new StagedTransferReconciliation();
        $id = $rejected
            ? $service->rejectCandidate($owner, $out, $in, 'Synthetic migration rejection')['id']
            : $service->confirmExact($owner, $out, $in)['id'];
        $table = $rejected ? 'staged_transfer_rejections' : 'staged_transfer_reconciliations';
        $other = $rejected ? 'staged_transfer_reconciliations' : 'staged_transfer_rejections';
        $this->assertDatabaseCount($other, 0);
        $before = (array) DB::table($table)->where('id', $id)->first();
        $evidence = new TransferDecisionEvidence();
        $snapshot = $evidence->forDecision($owner, $id);
        $this->assertSame('captured', $snapshot['status']);
        $this->assertNotNull($before['evidence_snapshot']);
        DB::statement('SET CONSTRAINTS ALL IMMEDIATE');

        $this->refusesDown($migration, 'Decision-time evidence requires review before rollback.');
        foreach ([$table, $other] as $name) {
            $this->assertTrue(Schema::hasColumns($name, ['evidence_snapshot', 'evidence_snapshot_digest']));
        }
        $this->assertSame($before, (array) DB::table($table)->where('id', $id)->first());
        $this->assertSame($snapshot, $evidence->forDecision($owner, $id));
        $this->rejectsWrite(fn () => DB::table($table)->where('id', $id)->update(['evidence_snapshot' => 'Synthetic rejected rewrite']));
        $this->assertDatabaseCount('staged_transfer_active_legs', $rejected ? 0 : 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_empty_snapshot_migration_down_and_reapply_restore_both_column_pairs_and_guards(): void
    {
        $migration = $this->migration('2026_11_29_202700_capture_transfer_decision_evidence');
        $tables = ['staged_transfer_reconciliations', 'staged_transfer_rejections'];
        foreach ($tables as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        DB::transaction(function () use ($migration, $tables): void {
            $migration->down();
            foreach ($tables as $table) {
                $this->assertFalse(Schema::hasColumn($table, 'evidence_snapshot'));
                $this->assertFalse(Schema::hasColumn($table, 'evidence_snapshot_digest'));
            }
            $migration->up();
            foreach ($tables as $table) {
                $this->assertTrue(Schema::hasColumns($table, ['evidence_snapshot', 'evidence_snapshot_digest']));
                $trigger = DB::selectOne('SELECT count(*) AS n FROM pg_trigger WHERE tgrelid = ?::regclass AND tgname = ? AND NOT tgisinternal AND tgenabled = ?', [$table, 'p2_decision_snapshot_guard', 'O']);
                $this->assertSame(1, (int) $trigger->n);
            }
        });
        $owner = User::factory()->create();
        [, , , $out] = $this->stage($owner, false);
        [, , , $in] = $this->stage($owner, true);
        $id = (new StagedTransferReconciliation())->confirmExact($owner, $out, $in)['id'];
        $this->assertSame('captured', (new TransferDecisionEvidence())->forDecision($owner, $id)['status']);
        $this->rejectsWrite(fn () => DB::table($tables[0])->where('id', $id)->update(['evidence_snapshot_digest' => str_repeat('a', 64)]));
        $this->assertDatabaseCount('transactions', 0);
    }
}
