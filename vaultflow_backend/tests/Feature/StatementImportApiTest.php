<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class StatementImportApiTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic current account', 'type' => 'LIQUIDITY']);
    }

    private function approvedDocument(User $owner): string
    {
        Sanctum::actingAs($owner, ['*']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 16/01/2040 - 20/03/2040\nValuta: EUR\nSaldo iniziale: 5,00\nSaldo finale: 4,00\nTotale entrate: 0,00\nTotale uscite: 1,00\n29/02/2040|29/02/2040|Synthetic debit|1,00|";
        $id = $this->postJson('/api/v1/documents', ['file' => UploadedFile::fake()->createWithContent('statement.txt', $text)])->assertOk()->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$id.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();

        return $id;
    }

    public function test_private_import_replay_and_current_revision_coverage(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->approvedDocument($owner);
        $url = '/api/v1/documents/'.$id.'/import-statement';
        $query = '/api/v1/documents/statement-coverage/'.$asset->id.'?start=2040-01-01&end=2040-03-31';
        $this->getJson($query)->assertOk()->assertJsonPath('data.source.status', 'unobserved');
        $first = $this->postJson($url, ['revision' => 1, 'asset_id' => $asset->id])
            ->assertOk()->assertJsonPath('data.replayed', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->postJson($url, ['revision' => 1, 'asset_id' => $asset->id])->assertOk()
            ->assertJsonPath('data.id', $first->json('data.id'))->assertJsonPath('data.replayed', true);
        $coverage = $this->getJson($query)->assertOk()
            ->assertJsonPath('data.source.status', 'partial')
            ->assertJsonPath('data.source.covered.0.start', '2040-01-16')
            ->assertJsonPath('data.source.covered.0.end', '2040-03-20')
            ->assertJsonPath('data.source.missing.0.end', '2040-01-15')
            ->assertJsonPath('data.source.missing.1.start', '2040-03-21')
            ->assertJsonPath('data.staged.status', 'partial')
            ->assertJsonPath('data.review_required.status', 'unobserved')
            ->assertJsonPath('data.posted', null);
        $this->assertStringContainsString('no-store', $coverage->headers->get('Cache-Control'));
        // Simulate source invalidation at the database boundary without deleting its immutable evidence.
        DB::table('financial_documents')->where('id', $id)->update(['status' => 'pending', 'validation_status' => 'unvalidated']);
        $this->getJson($query)->assertOk()->assertJsonPath('data.source.status', 'unobserved');
        $this->postJson($url, ['revision' => 1, 'asset_id' => $asset->id])->assertUnprocessable();
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_foreign_resources_and_limited_tokens_cannot_read_or_import(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $id = $this->approvedDocument($owner);
        $foreignOwner = User::factory()->create();
        $foreignAsset = $this->asset($foreignOwner);
        $url = '/api/v1/documents/'.$id.'/import-statement';
        $query = '/api/v1/documents/statement-coverage/'.$asset->id.'?start=2040-01-01&end=2040-03-31';
        $failure = $this->postJson($url, ['revision' => 1, 'asset_id' => $foreignAsset->id])->assertNotFound();
        $this->assertStringContainsString('no-store', $failure->headers->get('Cache-Control'));
        Sanctum::actingAs($foreignOwner, ['*']);
        $this->getJson($query)->assertNotFound();
        $this->postJson($url, ['revision' => 1, 'asset_id' => $foreignAsset->id])->assertNotFound();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($query)->assertForbidden();
        $this->postJson($url, ['revision' => 1, 'asset_id' => $asset->id])->assertForbidden();
        $this->assertDatabaseCount('statement_imports', 0);
    }
}
