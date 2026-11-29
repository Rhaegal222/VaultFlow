<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\DocumentReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DocumentTypedReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_corrected_medical_dates_preserve_original_and_reject_invalid_fields(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('test.txt',
            "Certificato medico\nInizio malattia: 01/02/2032\nPrognosi fino al: 03/02/2032")])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $original = $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence');
        foreach ([['diagnosis' => 'synthetic'], ['absence_end' => '2032-01-01']] as $invalid) {
            $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm', 'corrections' => $invalid])->assertUnprocessable();
        }
        $this->postJson($url.'/review', ['revision' => 1, 'decision' => 'confirm',
            'corrections' => ['absence_end' => '2032-02-04']])->assertOk()->assertJsonPath('data.status', 'validated');
        $this->assertSame($original, $this->getJson($url.'/extractions/1')->assertOk()->json('data.evidence'));
        $review = DocumentReview::firstOrFail();
        $this->assertSame(['absence_end' => '2032-02-04'], $review->corrections);
        $this->assertStringNotContainsString('2032-02-04', $review->getRawOriginal('corrections'));
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
