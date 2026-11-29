<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StagedTransferReconciliation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class StagedTransferReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $asset, bool $credit, string $end = '31/03/2043', string $description = 'Synthetic transfer'): array
    {
        $closing = $credit ? '37,00' : '23,00';
        $credits = $credit ? '7,00' : '0,00';
        $debits = $credit ? '0,00' : '7,00';
        $movement = $credit ? '|7,00' : '7,00|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/01/2043 - $end\nValuta: EUR\nSaldo iniziale: 30,00\nSaldo finale: $closing\nTotale entrate: $credits\nTotale uscite: $debits\n12/02/2043|12/02/2043|$description|$movement";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('transfer.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        return [DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id'), $doc->id];
    }

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic transfer account', 'type' => 'LIQUIDITY', 'balance' => '31.00']);
    }

    public function test_exact_pair_replay_and_reversal_preserve_source_and_balance(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        [$out] = $this->stage($owner, $a, false);
        [$in] = $this->stage($owner, $b, true);
        $service = new StagedTransferReconciliation();
        $pair = $service->confirmExact($owner, $out, $in);
        $this->assertFalse($pair['replayed']);
        $this->assertSame(['id' => $pair['id'], 'replayed' => true], $service->confirmExact($owner, $out, $in));
        $this->assertDatabaseCount('staged_transfer_active_legs', 2);
        $reversal = $service->reverse($owner, $pair['id'], 'Synthetic correction');
        $this->assertFalse($reversal['replayed']);
        $this->assertTrue($service->reverse($owner, $pair['id'], 'Synthetic correction')['replayed']);
        $this->assertDatabaseCount('staged_transfer_active_legs', 0);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('staged_transfer_reversals', 1);
        $this->assertDatabaseCount('statement_import_rows', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('31.00', $a->refresh()->balance);
        $this->assertSame('31.00', $b->refresh()->balance);
        foreach ([
            fn () => $service->reverse($owner, $pair['id'], 'Synthetic changed reason'),
            fn () => $service->confirmExact($owner, $out, $in),
            fn () => $service->reverse(User::factory()->create(), $pair['id'], 'Synthetic correction'),
        ] as $invalid) {
            try {
                $invalid();
                $this->fail('Invalid command accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('staged_transfer_reversals', 1);
            }
        }
    }

    public function test_ambiguous_stale_foreign_and_overlapping_evidence_cannot_confirm(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        [$out] = $this->stage($owner, $a, false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        [, $otherDoc] = $this->stage($owner, $this->asset($owner), true, description: 'Synthetic competing credit');
        $other = User::factory()->create();
        [$foreign] = $this->stage($other, $this->asset($other), true);
        $service = new StagedTransferReconciliation();
        foreach ([$in, $foreign] as $candidate) {
            try {
                $service->confirmExact($owner, $out, $candidate);
                $this->fail('Invalid pair accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('staged_transfer_reconciliations', 0);
            }
        }
        DB::table('financial_documents')->where('id', $otherDoc)->update(['status' => 'pending']);
        $this->stage($owner, $a, false, '30/04/2043');
        $this->expectException(ValidationException::class);
        $service->confirmExact($owner, $out, $in);
    }

    public function test_reviewed_duplicate_contributes_provenance_without_an_extra_transfer_candidate(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        [$out] = $this->stage($owner, $a, false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        [$alias] = $this->stage($owner, $a, false, '30/04/2043');
        $importId = DB::table('statement_import_rows')->where('id', $alias)->value('statement_import_id');
        (new \App\Services\Reconciliation\StatementOverlapReview())->review($owner, $importId, [$alias => $out], 'Synthetic reviewed duplicate');
        $service = new StagedTransferReconciliation();
        $receipt = $service->confirmExact($owner, $out, $in);
        $this->assertFalse($receipt['replayed']);
        $this->assertDatabaseCount('statement_import_rows', 3);
        $this->assertDatabaseCount('staged_transfer_active_legs', 2);
        $this->assertDatabaseMissing('staged_transfer_active_legs', ['statement_import_row_id' => $alias]);
        $this->assertDatabaseCount('transactions', 0);
        $this->expectException(ValidationException::class);
        $service->confirmExact($owner, $alias, $in);
    }


    public function test_exact_transfer_api_requires_full_token_and_preserves_history(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $base = '/api/v1/documents/reconciliation/transfers';
        $payload = ['outflow_id' => $out, 'inflow_id' => $in];
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['issue:2fa']);
        $this->postJson($base.'/confirm-exact', $payload)->assertForbidden();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $this->postJson($base.'/confirm-exact', $payload + ['window_days' => 90])->assertUnprocessable();
        $pair = $this->postJson($base.'/confirm-exact', $payload)->assertOk()->assertJsonPath('data.replayed', false);
        $this->assertStringContainsString('no-store', $pair->headers->get('Cache-Control'));
        $id = $pair->json('data.id');
        $this->postJson($base.'/confirm-exact', $payload)->assertOk()->assertJsonPath('data.replayed', true);
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($base.'/'.$id.'/reverse', ['reason' => 'Synthetic foreign'])->assertUnprocessable();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $this->postJson($base.'/'.$id.'/reverse', ['reason' => 'Synthetic reversal'])->assertOk()->assertJsonPath('data.replayed', false);
        $this->assertDatabaseCount('staged_transfer_active_legs', 0);
        $this->assertDatabaseCount('staged_transfer_reversals', 1);
        $this->assertDatabaseCount('transactions', 0);
    }


    public function test_database_rejects_foreign_or_reversed_direction_and_unrelated_active_leg(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $other = User::factory()->create();
        [$foreign] = $this->stage($other, $this->asset($other), true);
        foreach ([[$out, $foreign], [$in, $out]] as [$debit, $credit]) {
            $this->rejectSql(fn () => DB::table('staged_transfer_reconciliations')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $owner->id,
                'outflow_row_id' => $debit, 'inflow_row_id' => $credit,
                'policy_version' => '1', 'window_days' => 3, 'decided_at' => now(),
            ]));
        }
        $service = new StagedTransferReconciliation();
        $pair = $service->confirmExact($owner, $out, $in);
        $this->assertDatabaseCount('p2_active_movement_reservations', 2);
        $this->rejectSql(fn () => DB::table('staged_transfer_active_legs')->insert([
            'statement_import_row_id' => $foreign, 'reconciliation_id' => $pair['id'],
        ]));
        $service->reverse($owner, $pair['id'], 'Synthetic correction');
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
    }

    private function rejectSql(callable $write): void
    {
        try {
            DB::transaction($write);
            $this->fail('Invalid direct write accepted.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
        }
    }

}
