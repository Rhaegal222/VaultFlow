<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DocumentClassificationTest extends TestCase
{
    use RefreshDatabase;

    private function unknown(): string
    {
        $id = $this->postJson('/api/v1/documents', ['file' =>
            UploadedFile::fake()->createWithContent('synthetic.txt', 'Synthetic unidentified document')])
            ->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk()->assertJsonPath('data.type', 'unknown');
        return '/api/v1/documents/'.$id;
    }

    public function test_manual_classification_preserves_evidence_and_requires_reprocessing(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $url = $this->unknown();
        $original = $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence');
        $this->postJson($url.'/classification', ['revision' => 1, 'type' => 'payslip'])
            ->assertOk()->assertJsonPath('data.status', 'pending')->assertJsonPath('data.type', 'payslip');
        $this->postJson($url.'/classification', ['revision' => 1, 'type' => 'loan_document'])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertUnprocessable();
        $this->postJson($url.'/reprocess')->assertOk()->assertJsonPath('data.revision', 2)
            ->assertJsonPath('data.type', 'payslip')->assertJsonPath('data.status', 'requires_review');
        $this->getJson($url.'/extractions/2')->assertOk()
            ->assertJsonPath('data.evidence.automatic_type', 'unknown')
            ->assertJsonPath('data.evidence.classification_source', 'manual');
        $this->assertSame($original, $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence'));
        $this->postJson($url.'/review', ['revision' => 2, 'decision' => 'confirm'])->assertUnprocessable();
        $this->assertDatabaseCount('document_classifications', 1);
        $this->assertDatabaseCount('payslips', 0);
    }

    public function test_foreign_owner_cannot_classify(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $url = $this->unknown();
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($url.'/classification', ['revision' => 1, 'type' => 'payslip'])->assertNotFound();
        $this->assertDatabaseCount('document_classifications', 0);
    }
}
