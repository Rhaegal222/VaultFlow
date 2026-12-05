<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Export\ExportDossierService;
use App\Services\Transactions\LegacyTransferReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyCashFlowDossierTest extends TestCase
{
    use RefreshDatabase;

    private function row(User $owner, array $attributes = []): Transaction
    {
        return Transaction::create(array_replace([
            'user_id' => $owner->id, 'date' => now()->subDays(5)->toDateString(), 'amount' => '17.23',
            'type' => 'INCOME', 'currency' => 'EUR', 'description' => 'Synthetic dossier',
            'category_id' => 'synthetic_income',
        ], $attributes));
    }

    public function test_dossier_uses_candidate_subtotals_and_does_not_claim_complete_cash_flow(): void
    {
        $owner = User::factory()->create();
        $this->row($owner);
        $this->row($owner, ['type' => 'EXPENSE', 'amount' => '21.29', 'category_id' => 'synthetic_cost']);
        $target = $this->row($owner, ['amount' => '88.00', 'category_id' => 'excluded_link']);
        $this->row($owner, ['date' => now()->subMonths(8)->toDateString(), 'matched_transfer_id' => $target->id]);
        $hold = $this->row($owner, ['amount' => '67.00', 'is_internal_transfer' => true]);
        $review = new LegacyTransferReview();
        $key = (string) Str::uuid();
        $review->request($owner, $hold->id, $key, 'Synthetic dossier review');
        $review->quarantine($owner, $hold->id, $key);
        $this->row($owner, ['currency' => null, 'category_id' => 'excluded_currency']);
        $this->row($owner, ['date' => now()->addDay()->toDateString(), 'category_id' => 'excluded_future']);
        $this->row(User::factory()->create(), ['category_id' => 'excluded_foreign']);

        $payload = app(ExportDossierService::class)->buildNetWorthSummary($owner, 6);
        $categories = $payload['sections'][1]['table']['rows'];
        $this->assertCount(2, $categories);
        $this->assertContains(['Synthetic income', 1, '17,23 €', '0,00 €'], $categories);
        $this->assertContains(['Synthetic cost', 1, '0,00 €', '21,29 €'], $categories);
        $summary = array_column($payload['sections'][2]['table']['rows'], 1, 0);
        $this->assertSame('17,23 €', $summary['Entrate candidate EUR']);
        $this->assertSame('21,29 €', $summary['Uscite candidate EUR']);
        $this->assertSame('-4,06 €', $summary['Differenza dei candidati EUR']);
        $this->assertSame(2, $summary['Trasferimenti non risolti']);
        $this->assertSame(1, $summary['Importi o valute non qualificati']);
        $this->assertSame('n/d', $summary['Flussi esterni completi']);
        $this->assertSame('n/d', $summary['Tasso di risparmio']);
        $this->assertSame(8, Transaction::query()->count());
        $this->assertTrue($hold->refresh()->is_internal_transfer);
        Sanctum::actingAs($owner, ['issue:2fa']);
        $response = $this->getJson('/api/v1/exports/dossier')->assertForbidden();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
