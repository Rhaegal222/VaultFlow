<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LabelledDocumentReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixed_term_contract_requires_valid_end_date(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $text = "Contratto di lavoro\nDatore di lavoro: Synthetic Employer\nData assunzione: 01/02/2035\nTipo contratto: tempo determinato";
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('contract.txt', $text)])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk()->assertJsonPath('data.type', 'employment_contract');
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm', 'corrections' => ['end_date' => '2035-01-31']])->assertUnprocessable();
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm', 'corrections' => ['end_date' => '2035-08-31']])->assertOk()->assertJsonPath('data.status', 'validated');
        $this->getJson($url.'/extractions/1')->assertOk()->assertJsonPath('data.evidence.fields.end_date', null);
        $this->assertDatabaseCount('transactions', 0);
    }
}
