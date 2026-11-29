<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementOverlapReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StatementOverlapReviewTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $asset, string $start, string $end): array
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 19,00\nSaldo finale: 13,00\nTotale entrate: 0,00\nTotale uscite: 6,00\n15/02/2042|15/02/2042|Synthetic debit|3,00|\n15/02/2042|15/02/2042|Synthetic debit|3,00|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('overlap.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $rows = DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->orderBy('source_row')->pluck('id')->all();

        return [$receipt->id, $rows, $doc->id];
    }

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '23.00']);
    }

    public function test_explicit_mapping_preserves_distinct_rows_and_is_idempotent(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $mapping = [$rows[0] => $baseline[0], $rows[1] => null];
        $service = new StatementOverlapReview();
        $result = $service->review($owner, $id, $mapping, 'Synthetic verified distinction');
        $this->assertFalse($result['replayed']);
        $this->assertSame(2, $result['row_count']);
        $this->assertTrue($service->review($owner, $id, array_reverse($mapping, true), 'Synthetic verified distinction')['replayed']);
        $stored = DB::table('statement_overlap_reviews')->first();
        $this->assertStringNotContainsString('Synthetic verified distinction', $stored->encrypted_decisions);
        $this->assertEquals($mapping, json_decode(Crypt::decryptString($stored->encrypted_decisions), true)['mapping']);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $this->assertDatabaseHas('statement_imports', ['id' => $id, 'status' => 'requires_review']);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('23.00', $asset->refresh()->balance);

        $this->expectException(ValidationException::class);
        $service->review($owner, $id, [$rows[0] => null, $rows[1] => null], 'Synthetic changed decision');
    }

    public function test_incomplete_reused_foreign_and_stale_targets_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline, $document] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $foreign = User::factory()->create();
        [, $foreignRows] = $this->stage($foreign, $this->asset($foreign), '01/01/2042', '31/03/2042');
        $service = new StatementOverlapReview();
        foreach ([
            [$rows[0] => null],
            [$rows[0] => $baseline[0], $rows[1] => $baseline[0]],
            [$rows[0] => $foreignRows[0], $rows[1] => null],
        ] as $invalid) {
            try {
                $service->review($owner, $id, $invalid, 'Synthetic review');
                $this->fail('Invalid review accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('statement_overlap_reviews', 0);
            }
        }
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $this->expectException(ValidationException::class);
        $service->review($owner, $id, [$rows[0] => $baseline[0], $rows[1] => null], 'Synthetic review');
    }
}
