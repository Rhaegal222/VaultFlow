<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class DocumentReviewHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_history_and_review_delta_are_owner_scoped(): void
    {
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('test.txt',
            "Certificato medico\nInizio malattia: 01/02/2032\nPrognosi fino al: 03/02/2032")])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        $this->getJson($url.'/extractions/1/review')->assertNotFound();
        $this->postJson($url.'/reprocess')->assertOk();
        $this->postJson($url.'/review', ['revision' => 2, 'decision' => 'confirm',
            'corrections' => ['absence_end' => '2032-02-04']])->assertOk();
        $this->getJson($url.'/history?per_page=1')->assertOk()
            ->assertJsonPath('data.total', 2)->assertJsonPath('data.data.0.revision', 2)
            ->assertJsonPath('data.data.0.decision', 'confirm');
        $this->getJson($url.'/extractions/2/review')->assertOk()
            ->assertJsonPath('data.corrections.absence_end', '2032-02-04');
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($url.'/history')->assertNotFound();
        $this->getJson($url.'/extractions/2/review')->assertNotFound();
    }
}
