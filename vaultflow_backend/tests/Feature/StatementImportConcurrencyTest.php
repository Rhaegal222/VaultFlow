<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class StatementImportConcurrencyTest extends TestCase
{
    // Independent workers must see committed fixtures, not a parent transaction.
    use DatabaseMigrations;

    private function statement(User $owner, string $start, string $end): string
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 5,00\nSaldo finale: 4,00\nTotale entrate: 0,00\nTotale uscite: 1,00\n10/02/2040|10/02/2040|Synthetic debit|1,00|";
        $document = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('race.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $document->id);
        app(DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');

        return $document->id;
    }

    public function test_concurrent_replay_and_overlap_preserve_batch_and_row_identity(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic race account', 'type' => 'LIQUIDITY', 'balance' => '14.00']);
        $first = $this->statement($owner, '01/01/2040', '31/03/2040');
        $second = $this->statement($owner, '01/02/2040', '15/04/2040');
        $lock = random_int(100000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach ([$first, $first, $second] as $documentId) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_statement_import.php'),
                    (string) $owner->id, $documentId, $asset->id, (string) $lock], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
                    'DB_URL' => false, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array',
                    'QUEUE_CONNECTION' => 'sync',
                ]);
                $worker->setTimeout(25);
                $workers[] = $worker;
                $worker->start();
                $this->assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY')));
            }
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $ids = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), 'Concurrent import worker failed.');
                $this->assertSame(1, preg_match('/ID=([a-f0-9-]{36})/', $worker->getOutput(), $match));
                $ids[] = $match[1];
            }
            $this->assertSame($ids[0], $ids[1]);
            $this->assertNotSame($ids[0], $ids[2]);
            $this->assertDatabaseCount('statement_imports', 2);
            $this->assertDatabaseCount('statement_import_rows', 2);
            $this->assertSame(['requires_review', 'staged'], DB::table('statement_imports')->orderBy('status')->pluck('status')->all());
            $this->assertDatabaseCount('transactions', 0);
            $this->assertSame('14.00', $asset->refresh()->balance);
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
            // Owner-scoped cascade must delete both staging data and parent lineage together.
            User::query()->whereKey($owner->id)->delete();
        }
        $this->assertDatabaseCount('statement_imports', 0);
        $this->assertDatabaseCount('statement_import_rows', 0);
    }
}
