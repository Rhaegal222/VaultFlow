<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/** C86/#31: synthetic C73 broker-acquisition subset, no posting authority. */
final class P6BrokerColdStartAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private function ingest(User $owner, string $text): \App\Models\FinancialDocument
    {
        return app(DocumentIngestionService::class)->ingest(
            $owner, UploadedFile::fake()->createWithContent('synthetic-broker.txt', $text)
        );
    }

    private function reconstruct(User $owner, Asset $account, array $fixtures, array $order): array
    {
        $service = new StatementImportApplication();
        $signature = [];
        foreach ($order as $key) {
            $text = $fixtures[$key];
            $doc = $this->ingest($owner, $text);
            $this->assertSame(hash('sha256', $text), $doc->content_hash);
            $this->assertSame(base64_encode($text), $doc->encrypted_content);
            $this->assertNotSame(base64_encode($text), $doc->getRawOriginal('encrypted_content'));
            app(DocumentProcessingService::class)->process($owner, $doc->id);
            app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
            $first = $service->import($owner, $doc->id, 1, $account->id);
            $this->assertFalse($first->replayed);
            $this->assertSame($doc->id, $this->ingest($owner, $text)->id);
            $again = $service->import($owner, $doc->id, 1, $account->id);
            $this->assertTrue($again->replayed);
            $this->assertSame($first->id, $again->id);
            $this->assertDatabaseHas('statement_balance_observations', [
                'statement_import_id' => $first->id,
                'closing_minor' => $key === 'jan' ? 3210 : 3170,
            ]);
            $rows = DB::table('statement_import_rows')->where('statement_import_id', $first->id)
                ->orderBy('source_row')->get();
            $this->assertCount($key === 'jan' ? 2 : 1, $rows);
            foreach ($rows as $row) {
                $evidence = json_decode(Crypt::decryptString($row->encrypted_evidence), true, 512, JSON_THROW_ON_ERROR);
                $this->assertSame($row->value_date, $evidence['valueDate']);
                $this->assertSame(1, $evidence['page']);
                $this->assertSame((int) $row->source_row, $evidence['row']);
                $signature[] = [$row->booking_date, $row->value_date, (int) $row->amount_minor, $evidence['page'], $evidence['row']];
            }
        }
        usort($signature, static fn (array $a, array $b) => strcmp($a[0], $b[0]));
        $this->assertSame([
            ['2013-01-30', '2013-02-02', 230, 1, 9],
            ['2013-01-31', null, -120, 1, 10],
            ['2013-02-12', null, -40, 1, 9],
        ], $signature);
        $this->assertSame('0.00', $account->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        return $signature;
    }

    public function test_broker_civil_dates_reacquired_from_empty_storage_in_both_orders(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertSame(17, (int) explode('.', DB::selectOne('SHOW server_version')->server_version)[0]);

        // Originals are encrypted database records, not external object-storage fixtures.
        foreach (['financial_documents', 'document_extractions', 'document_reviews', 'statement_imports',
            'statement_import_rows', 'statement_balance_observations', 'transactions', 'assets', 'jobs'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $fixtures = [
            'jan' => "Trade Republic\nStatement\nPeriod: 2013-01-01 - 2013-01-31\nCurrency: EUR\nOpening balance: 31.00\nClosing balance: 32.10\nTotal credits: 2.30\nTotal debits: 1.20\n2013-01-30|2013-02-02|interest|Synthetic credit|2.30|33.30||\n2013-01-31||card_payment|Synthetic debit|-1.20|32.10||",
            'feb' => "Trade Republic\nStatement\nPeriod: 2013-02-01 - 2013-02-28\nCurrency: EUR\nOpening balance: 32.10\nClosing balance: 31.70\nTotal credits: 0.00\nTotal debits: 0.40\n2013-02-12|card_payment|Synthetic legacy debit|-0.40|31.70||",
        ];
        $a = User::factory()->create();
        $b = User::factory()->create();
        $makeAccount = static fn (User $owner) => Asset::create([
            'user_id' => $owner->id, 'name' => 'Synthetic broker cash',
            'type' => 'LIQUIDITY', 'balance' => '0.00',
        ]);
        $first = $this->reconstruct($a, $makeAccount($a), $fixtures, ['jan', 'feb']);
        $second = $this->reconstruct($b, $makeAccount($b), $fixtures, ['feb', 'jan']);
        $this->assertSame($first, $second);
        $this->assertDatabaseCount('statement_imports', 4);
        $this->assertDatabaseCount('statement_import_rows', 6);
        $this->assertDatabaseCount('financial_documents', 4);

        // A bad value date and an unsupported row shape must not create reviewed evidence.
        foreach ([
            str_replace('2013-02-02', '2013-02-30', $fixtures['jan']),
            str_replace('32.10||', '32.10|||unexpected', $fixtures['jan']),
        ] as $invalid) {
            $doc = $this->ingest($a, $invalid);
            try {
                app(DocumentProcessingService::class)->process($a, $doc->id);
                $this->fail('Invalid broker document was processed.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Document processing failed; manual review required.', $exception->getMessage());
                $this->assertSame('failed', $doc->refresh()->status);
            }
            $this->assertDatabaseMissing('document_extractions', ['financial_document_id' => $doc->id]);
        }
        $this->assertDatabaseCount('financial_documents', 6);
        $this->assertDatabaseCount('statement_imports', 4);
        $this->assertDatabaseCount('statement_import_rows', 6);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('jobs', 0);
    }
}
