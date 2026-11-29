<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\DocumentReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StatementCorrectionReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_statement_corrections_require_full_reconciliation_and_preserve_original(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/01/2035 - 31/01/2035\nValuta: EUR\nSaldo iniziale: 10,00\nSaldo finale: 8,00\nTotale entrate: 0,00\nTotale uscite: 2,00\n02/01/2035|02/01/2035|Synthetic debit|3,00|";
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('test.txt', $text)])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $original = $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence');
        foreach ([
            ['closingMinor' => 700],
            ['movements' => [['index' => 0, 'amountMinor' => 200]]],
            ['movements' => [['index' => 0, 'page' => 2]]],
            ['movements' => [['index' => 99, 'amountMinor' => -200]]],
        ] as $invalid) {
            $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm', 'corrections' => $invalid])->assertUnprocessable();
        }
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertUnprocessable();
        $corrections = ['movements' => [['index' => 0, 'amountMinor' => -200]]];
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm', 'corrections' => $corrections])
            ->assertOk()->assertJsonPath('data.status', 'validated');
        $this->assertSame($original, $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence'));
        $this->assertSame($corrections, DocumentReview::query()->where('document_extraction_id', \App\Models\DocumentExtraction::query()->where('financial_document_id', $id)->where('revision', 1)->firstOrFail()->id)->firstOrFail()->corrections);
        $this->assertDatabaseCount('transactions', 0);
    }
}
