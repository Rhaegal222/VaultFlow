<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class DocumentDeduplicationConcurrencyTest extends TestCase
{
    // Independent subprocesses must see committed fixtures, not a parent transaction.
    use DatabaseMigrations;

    protected function tearDown(): void
    {
        // Independent connections commit; clear only our synthetic owners before rollback.
        try {
            if ($this->app !== null) {
                foreach ($this->testOwners as $id) {
                    User::query()->whereKey($id)->delete();
                }
            }
        } finally {
            parent::tearDown();
        }
    }

    private array $testOwners = [];

    private function owner(): User
    {
        $user = User::factory()->create();
        $this->testOwners[] = $user->id;
        return $user;
    }

    public function test_simultaneous_uploads_return_one_document_per_owner(): void
    {
        $owner = $this->owner();
        $other = $this->owner();
        $lock = random_int(100000, 2000000000);
        $processes = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach ([$owner, $owner, $other] as $user) {
                $process = new Process([PHP_BINARY, base_path('tests/Support/concurrent_document_upload.php'),
                    (string) $user->id, (string) $lock], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
                    'DB_URL' => false, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array',
                    'QUEUE_CONNECTION' => 'sync',
                ]);
                $process->setTimeout(25);
                $processes[] = $process;
                $process->start();
                $this->assertTrue($process->waitUntil(static fn ($type, $output) => str_contains($output, 'READY')));
            }
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $ids = [];
            foreach ($processes as $process) {
                $process->wait();
                $this->assertTrue($process->isSuccessful(), 'Concurrent upload worker failed.');
                $this->assertSame(1, preg_match('/ID=([a-f0-9-]{36})/', $process->getOutput(), $match));
                $ids[] = $match[1];
            }
            $this->assertSame($ids[0], $ids[1]);
            $this->assertNotSame($ids[0], $ids[2]);
            $this->assertDatabaseCount('financial_documents', 2);
            $this->assertDatabaseHas('financial_documents', ['id' => $ids[0], 'user_id' => $owner->id]);
            $this->assertDatabaseHas('financial_documents', ['id' => $ids[2], 'user_id' => $other->id]);
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            }
            foreach ($processes as $process) {
                $process->stop(1);
            }
        }
    }

    public function test_replay_does_not_reset_revision_and_reprocess_preserves_original(): void
    {
        $owner = $this->owner();
        $intake = app(DocumentIngestionService::class);
        $processing = app(DocumentProcessingService::class);
        $file = UploadedFile::fake()->createWithContent('synthetic.txt', 'Synthetic unknown document');
        $doc = $intake->ingest($owner, $file);
        $processing->process($owner, $doc->id);
        $again = $intake->ingest($owner, $file);
        $this->assertSame($doc->id, $again->id);
        $this->assertSame(1, (int) $again->revision);
        $this->assertSame('requires_review', $again->status);
        $next = $processing->process($owner, $doc->id);
        $this->assertSame(2, (int) $next->revision);
        $this->assertSame($doc->content_hash, $next->content_hash);
        $this->assertDatabaseCount('financial_documents', 1);
        $this->assertDatabaseCount('document_extractions', 2);
        $this->assertDatabaseCount('transactions', 0);
    }
}
