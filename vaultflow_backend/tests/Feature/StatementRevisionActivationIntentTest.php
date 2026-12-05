<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionActivationIntent;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StatementRevisionActivationIntentTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_table_rebuild_retains_guard_when_function_survives(): void
    {
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        DB::statement('DROP TABLE statement_revision_activation_intents');
        $this->assertNotNull(DB::selectOne("SELECT to_regprocedure('p2_guard_revision_activation_intent()') AS guard")->guard);
        $migration = require database_path('migrations/2026_12_01_010000_create_statement_revision_activation_intents.php');
        $migration->up();
        $triggers = DB::table('pg_trigger')->whereRaw("tgrelid = 'statement_revision_activation_intents'::regclass")
            ->whereIn('tgname', ['p2_revision_intent_guard', 'p2_revision_intent_truncate_guard'])
            ->orderBy('tgname')->pluck('tgname')->all();
        $this->assertSame(['p2_revision_intent_guard', 'p2_revision_intent_truncate_guard'], $triggers);
        try {
            DB::transaction(fn () => DB::statement('TRUNCATE statement_revision_activation_intents'));
            $this->fail('Rebuilt intent truncate guard missing.');
        } catch (QueryException $error) {
            $this->assertSame('23514', $error->errorInfo[0]);
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/08/2042 - 31/08/2042\nValuta: EUR\nSaldo iniziale: 8,71\nSaldo finale: 6,34\nTotale entrate: 0,00\nTotale uscite: 2,37\n09/08/2042|09/08/2042|Synthetic movement|2,37|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('intent.txt', $text));
        $import = app(StatementImportApplication::class);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $previous = $import->import($owner, $doc->id, 1, $asset->id);
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 2, 'confirm');
        $current = $import->import($owner, $doc->id, 2, $asset->id);
        $old = DB::table('statement_import_rows')->where('statement_import_id', $previous->id)->value('id');
        $new = DB::table('statement_import_rows')->where('statement_import_id', $current->id)->value('id');
        $review = app(StatementRevisionReview::class);
        // Explicit unmatched partition, not proof of a new economic event.
        $review->record($owner, $current->id, $previous->id, [$new => null], [$old], 'Synthetic unresolved difference');
        $scope = $review->consumptionScope($owner, $current->id);
        self::assertNotNull($scope);
        $args = [$owner, (string) Str::uuid(), $current->id, $scope['current_extraction_id'],
            $scope['review_id'], 2, $scope['graph_fingerprint'], str_repeat('a', 64), [
                ['row_id' => $new, 'code' => 'new_event', 'reason' => 'Synthetic proposed event'],
                ['row_id' => $old, 'code' => 'retired_unconsumed', 'reason' => 'Synthetic proposed retirement'],
            ]];
        return [$args, $doc->id];
    }

    public function test_intent_is_encrypted_and_replayed_without_activation(): void
    {
        [$args, $doc] = $this->fixture();
        $service = app(StatementRevisionActivationIntent::class);
        $first = $service->record(...$args);
        self::assertFalse($first['replayed']);
        foreach (['identity_promoted', 'activation_authority', 'posting_authority'] as $flag) {
            self::assertFalse($first[$flag]);
        }
        $row = DB::table('statement_revision_activation_intents')->first();
        $plain = Crypt::decryptString($row->encrypted_evidence);
        self::assertSame($row->evidence_digest, hash('sha256', $plain));
        self::assertStringNotContainsString('Synthetic proposed event', $row->encrypted_evidence);
        $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($args[7], $payload['request']['accounting_state_digest']);
        self::assertSame($row->request_digest, hash('sha256', json_encode($payload['request'], JSON_THROW_ON_ERROR)));
        $args[8] = array_reverse($args[8]);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertSame(array_replace($first, ['replayed' => true]), $service->record(...$args));
        $args[7] = str_repeat('b', 64);
        $this->reject(fn () => $service->record(...$args));
        $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_incomplete_duplicate_wrong_side_and_stale_intents_are_refused(): void
    {
        [$args] = $this->fixture();
        $service = app(StatementRevisionActivationIntent::class);
        foreach ([
            array_replace($args, [8 => [$args[8][0]]]),
            array_replace($args, [8 => [$args[8][0], $args[8][0]]]),
            array_replace($args, [8 => [array_replace($args[8][0], ['code' => 'retired_unconsumed']), $args[8][1]]]),
            array_replace($args, [6 => str_repeat('b', 64)]),
            array_replace($args, [5 => 3]),
        ] as $invalid) {
            $this->reject(fn () => $service->record(...$invalid));
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
    }

    public function test_database_guards_and_transaction_rollback(): void
    {
        [$args] = $this->fixture();
        $service = app(StatementRevisionActivationIntent::class);
        // Existing test transaction is a savepoint; no production commit is made.
        DB::beginTransaction();
        try {
            $service->record(...$args);
            $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
        $service->record(...$args);
        $row = (array) DB::table('statement_revision_activation_intents')->first();
        $foreign = User::factory()->create();
        foreach ([
            fn () => DB::table('statement_revision_activation_intents')->where('id', $row['id'])->update(['request_digest' => str_repeat('c', 64)]),
            fn () => DB::table('statement_revision_activation_intents')->where('id', $row['id'])->delete(),
            fn () => DB::statement('TRUNCATE statement_revision_activation_intents'),
            fn () => DB::table('statement_revision_activation_intents')->insert(array_replace($row, ['id' => (string) Str::uuid(), 'user_id' => $foreign->id])),
        ] as $attempt) {
            try {
                DB::transaction($attempt);
                self::fail('Database guard accepted invalid write.');
            } catch (QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 1);
    }

    public function test_fresh_v1_intent_inside_transaction_preserves_document_first_lock_order(): void
    {
        [$args] = $this->fixture();
        $service = app(StatementRevisionActivationIntent::class);
        DB::beginTransaction();
        try {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $first = $service->record(...$args);
            $locks = $this->lockedTables(DB::getQueryLog());
            self::assertNotEmpty($locks);
            self::assertSame('financial_documents', $locks[0]);
            self::assertContains('users', $locks);
            DB::flushQueryLog();
            self::assertSame(array_replace($first, ['replayed' => true]), $service->record(...$args));
            self::assertSame(['users'], $this->lockedTables(DB::getQueryLog()));
            $this->assertDatabaseCount('statement_revision_activation_intents', 1);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
            DB::rollBack();
        }
        $this->assertDatabaseCount('statement_revision_activation_intents', 0);
    }

    private function lockedTables(array $queries): array
    {
        $tables = [];
        foreach ($queries as $query) {
            $sql = strtolower($query['query']);
            if (str_contains($sql, 'for update')
                && preg_match('/\bfrom\s+"(financial_documents|users)"/', $sql, $match)) {
                $tables[] = $match[1];
            }
        }
        return $tables;
    }

    private function reject(\Closure $command): void
    {
        try {
            $command();
            self::fail('Invalid intent accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }
}
