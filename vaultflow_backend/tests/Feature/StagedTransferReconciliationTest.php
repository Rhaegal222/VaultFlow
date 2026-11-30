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

    private function stage(User $owner, Asset $asset, bool $credit, string $end = '31/03/2043', string $description = 'Synthetic transfer', int $minor = 700, string $booking = '12/02/2043'): array
    {
        $format = static fn (int $cents): string => intdiv($cents, 100).','.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
        $closing = $format($credit ? 3000 + $minor : 3000 - $minor);
        $credits = $credit ? $format($minor) : '0,00';
        $debits = $credit ? '0,00' : $format($minor);
        $movement = $credit ? '|'.$format($minor) : $format($minor).'|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/01/2043 - $end\nValuta: EUR\nSaldo iniziale: 30,00\nSaldo finale: $closing\nTotale entrate: $credits\nTotale uscite: $debits\n$booking|$booking|$description|$movement";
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

    public function test_revision_inventory_authenticates_historical_transfer_and_includes_counterparty(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        [$out, $document] = $this->stage($owner, $a, false);
        [$in, $counterpartyDocument] = $this->stage($owner, $b, true);
        $transfers = new StagedTransferReconciliation();
        $pair = $transfers->confirmExact($owner, $out, $in);
        $prior = DB::table('statement_import_rows')->where('id', $out)->value('statement_import_id');
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $document);
        app(DocumentReviewService::class)->decide($owner, $document, 2, 'confirm');
        $next = app(StatementImportApplication::class)->import($owner, $document, 2, $a->id);
        $new = DB::table('statement_import_rows')->where('statement_import_id', $next->id)->value('id');
        $review = new \App\Services\Reconciliation\StatementRevisionReview();
        $review->record($owner, $next->id, $prior, [$new => $out], [], 'Synthetic correspondence');
        $report = $review->activationPrerequisites($owner, $next->id);
        $inventory = $report['historical_dependencies'];
        $this->assertSame('inspected', $inventory['status']);
        $this->assertSame(3, $inventory['affected_imports']);
        $this->assertSame(3, $inventory['affected_rows']);
        $this->assertSame(1, $inventory['authenticated_revision_receipts']);
        $this->assertSame(1, $inventory['historical_transfer_pairs']);
        $this->assertSame(1, $inventory['authenticated_transfer_snapshots']);
        $this->assertFalse($report['activation_allowed']);
        $this->assertNull($inventory['posting_consumption']);
        $scope = $review->consumptionScope($owner, $next->id);
        $this->assertNotNull($scope);
        $expected = [$out, $in, $new];
        sort($expected, SORT_STRING);
        $this->assertSame($expected, $scope['source_row_ids']);
        $this->assertSame($scope, $review->consumptionScope($owner, $next->id));
        $foreignOwner = User::factory()->create();
        [$foreignRow] = $this->stage($foreignOwner, $this->asset($foreignOwner), true);
        $this->assertNotContains($foreignRow, $review->consumptionScope($owner, $next->id)['source_row_ids']);
        $this->assertSame($scope, $review->consumptionScope($owner, $next->id));
        try {
            $review->consumptionScope($foreignOwner, $next->id);
            $this->fail('Foreign revision scope accepted.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(404, $e->getStatusCode());
        }
        // Unconnected owned evidence is not silently added to this graph.
        [$unrelated] = $this->stage($owner, $this->asset($owner), true, description: 'Synthetic unrelated source');
        $this->assertNotContains($unrelated, $review->consumptionScope($owner, $next->id)['source_row_ids']);
        $this->assertSame($scope, $review->consumptionScope($owner, $next->id));
        $this->assertDatabaseCount('staged_transfer_active_legs', 2);
        $transfers->reverse($owner, $pair['id'], 'Synthetic correction');
        $this->assertSame($inventory, $review->activationPrerequisites($owner, $next->id)['historical_dependencies']);
        // Historical graph pin is intentionally independent of present transfer validity.
        $this->assertSame($scope, $review->consumptionScope($owner, $next->id));
        // A later counterparty revision has no direct transfer edge of its own.
        $counterpartyPrior = DB::table('statement_import_rows')->where('id', $in)->value('statement_import_id');
        DB::table('financial_documents')->where('id', $counterpartyDocument)->update(['status' => 'pending']);
        $this->assertNull($review->consumptionScope($owner, $next->id));
        app(DocumentProcessingService::class)->process($owner, $counterpartyDocument);
        app(DocumentReviewService::class)->decide($owner, $counterpartyDocument, 2, 'confirm');
        $counterpartyNext = app(StatementImportApplication::class)->import($owner, $counterpartyDocument, 2, $b->id);
        $held = $review->activationPrerequisites($owner, $next->id);
        $this->assertSame(4, $held['historical_dependencies']['affected_imports']);
        $this->assertSame(1, $held['historical_dependencies']['unreviewed_prior_revisions']);
        $this->assertContains('prior_revision_correspondence_required', $held['blockers']);
        $this->assertNull($review->consumptionScope($owner, $next->id));
        $counterpartyRow = DB::table('statement_import_rows')->where('statement_import_id', $counterpartyNext->id)->value('id');
        $review->record($owner, $counterpartyNext->id, $counterpartyPrior, [$counterpartyRow => $in], [], 'Synthetic counterparty correspondence');
        $complete = $review->activationPrerequisites($owner, $next->id);
        $this->assertSame(2, $complete['historical_dependencies']['connected_documents']);
        $this->assertSame(2, $complete['historical_dependencies']['authenticated_revision_receipts']);
        $this->assertSame(0, $complete['historical_dependencies']['unreviewed_prior_revisions']);
        $this->assertFalse($complete['activation_allowed']);
        $updated = $review->consumptionScope($owner, $next->id);
        $this->assertNotNull($updated);
        $expected[] = $counterpartyRow;
        sort($expected, SORT_STRING);
        $this->assertSame($expected, $updated['source_row_ids']);
        $this->assertSame($scope['current_extraction_id'], $updated['current_extraction_id']);
        $this->assertNotSame($scope['scope_digest'], $updated['scope_digest']);
        $this->assertNotSame($scope['graph_fingerprint'], $updated['graph_fingerprint']);
        try {
            $review->withVerifiedConsumptionScope($owner, $next->id, $scope['current_extraction_id'],
                $scope['graph_fingerprint'], fn () => $this->fail('Obsolete connected scope accepted.'));
            $this->fail('Obsolete pin accepted.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
        $this->assertSame($updated, $review->withVerifiedConsumptionScope($owner, $next->id,
            $updated['current_extraction_id'], $updated['graph_fingerprint'], fn (array $verified) => $verified));
        $this->assertDatabaseCount('staged_transfer_active_legs', 0);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_historical_snapshot_source_integrity_rejects_changed_or_incomplete_membership(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $pair = (new StagedTransferReconciliation())->confirmExact($owner, $out, $in);
        $stored = DB::table('staged_transfer_reconciliations')->where('id', $pair['id'])->first();
        $payload = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($stored->evidence_snapshot), true, 512, JSON_THROW_ON_ERROR);
        $rows = DB::table('statement_import_rows')->get()->keyBy('id');
        $batches = DB::table('statement_imports')->where('user_id', $owner->id)->get()->keyBy('id');
        $integrity = new \App\Services\Reconciliation\TransferSnapshotSourceIntegrity($rows, $batches);
        $this->assertTrue($integrity->matches($payload));
        $changed = $payload;
        $changed['scope'][$out]['source_ciphertext_hashes'][$out] = str_repeat('0', 64);
        $this->assertFalse($integrity->matches($changed));
        $incomplete = $payload;
        unset($incomplete['scope'][$in]);
        $this->assertFalse($integrity->matches($incomplete));
        $duplicate = $payload;
        $duplicate['scope'][$out]['source_ids'][] = $out;
        $this->assertFalse($integrity->matches($duplicate));
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('transactions', 0);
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


    public function test_reviewed_residual_preserves_source_and_requires_explicit_classification(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true, minor: 699);
        $service = new StagedTransferReconciliation();
        try {
            $service->confirmExact($owner, $out, $in);
            $this->fail('Nonexact transfer automatically confirmed.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('staged_transfer_reconciliations', 0);
        }
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/transfers';
        $payload = ['outflow_id' => $out, 'inflow_id' => $in, 'classification' => 'fee', 'reason' => 'Synthetic reviewed difference'];
        $this->postJson($base.'/confirm-residual', $payload + ['residual_minor' => 0])->assertUnprocessable();
        $response = $this->postJson($base.'/confirm-residual', $payload)->assertOk()->assertJsonPath('data.replayed', false);
        $id = $response->json('data.id');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->postJson($base.'/confirm-residual', $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->postJson($base.'/confirm-residual', array_replace($payload, ['reason' => 'Changed synthetic reason']))->assertUnprocessable();
        $this->assertDatabaseHas('staged_transfer_reconciliations', ['id' => $id, 'decision_kind' => 'reviewed_residual',
            'residual_minor' => -1, 'residual_classification' => 'fee']);
        $this->assertDatabaseHas('statement_import_rows', ['id' => $out, 'amount_minor' => -700]);
        $this->assertDatabaseHas('statement_import_rows', ['id' => $in, 'amount_minor' => 699]);
        $this->assertDatabaseCount('p2_active_movement_reservations', 2);
        $this->postJson($base.'/'.$id.'/reverse', ['reason' => 'Synthetic review reversal'])->assertOk();
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reviewed_exact_choice_resolves_ambiguity_without_automatic_selection(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        [$competitor] = $this->stage($owner, $this->asset($owner), true, description: 'Synthetic alternative credit');
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/transfers';
        $pair = ['outflow_id' => $out, 'inflow_id' => $in];
        $this->postJson($base.'/confirm-exact', $pair)->assertUnprocessable();
        $this->postJson($base.'/confirm-reviewed-exact', $pair)->assertUnprocessable();
        $payload = $pair + ['reason' => 'Synthetic explicit choice'];
        $receipt = $this->postJson($base.'/confirm-reviewed-exact', $payload)->assertOk()->assertJsonPath('data.replayed', false);
        $id = $receipt->json('data.id');
        $this->postJson($base.'/confirm-reviewed-exact', $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->postJson($base.'/confirm-reviewed-exact', ['outflow_id' => $out, 'inflow_id' => $competitor, 'reason' => 'Synthetic competing choice'])->assertUnprocessable();
        $this->assertDatabaseHas('staged_transfer_reconciliations', ['id' => $id, 'decision_kind' => 'reviewed_exact', 'residual_minor' => 0]);
        $this->assertDatabaseCount('p2_active_movement_reservations', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_rejected_pair_cannot_confirm_or_remove_ambiguity_implicitly(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        [$competitor] = $this->stage($owner, $this->asset($owner), true, description: 'Synthetic alternative credit');
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/transfers';
        $payload = ['outflow_id' => $out, 'inflow_id' => $in, 'reason' => 'Synthetic reviewed rejection'];
        $first = $this->postJson($base.'/reject-candidate', $payload)->assertOk()->assertJsonPath('data.replayed', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->postJson($base.'/reject-candidate', $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->postJson($base.'/confirm-reviewed-exact', $payload)->assertUnprocessable();
        $this->postJson($base.'/confirm-exact', ['outflow_id' => $out, 'inflow_id' => $competitor])->assertUnprocessable();
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        $this->assertDatabaseCount('staged_transfer_rejections', 1);
        $this->postJson($base.'/confirm-reviewed-exact', ['outflow_id' => $out, 'inflow_id' => $competitor, 'reason' => 'Synthetic alternate choice'])->assertOk();
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_current_transfer_decision_distinguishes_stale_ambiguous_and_reversed_history(): void
    {
        $owner = User::factory()->create();
        [$out, $document] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $id = $service->confirmExact($owner, $out, $in)['id'];
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $url = '/api/v1/documents/reconciliation/transfers/'.$id;
        $first = $this->getJson($url)->assertOk()->assertJsonPath('data.current_status', 'reconciled')
            ->assertJsonPath('data.source_current', true)->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        [, $alternative] = $this->stage($owner, $this->asset($owner), true, description: 'Synthetic later competitor');
        $this->getJson($url)->assertOk()->assertJsonPath('data.current_status', 'requires_review')
            ->assertJsonPath('data.blocker', 'uniqueness_changed')->assertJsonPath('data.historical_kind', 'exact');
        DB::table('financial_documents')->where('id', $alternative)->update(['status' => 'pending']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.current_status', 'reconciled');
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.current_status', 'requires_review')
            ->assertJsonPath('data.source_current', false);
        $service->reverse($owner, $id, 'Synthetic reversal');
        $this->getJson($url)->assertOk()->assertJsonPath('data.current_status', 'reversed')
            ->assertJsonPath('data.historical_kind', 'exact');
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($url)->assertNotFound();
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_current_rejected_candidate_has_no_active_reservation(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $id = (new StagedTransferReconciliation())->rejectCandidate($owner, $out, $in, 'Synthetic rejection')['id'];
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $this->getJson('/api/v1/documents/reconciliation/transfers/'.$id)->assertOk()
            ->assertJsonPath('data.current_status', 'rejected')->assertJsonPath('data.historical_kind', 'rejected_candidate')
            ->assertJsonPath('data.source_current', true)->assertJsonPath('data.active_membership', false)
            ->assertJsonMissingPath('data.encrypted_review_reason');
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
    }

    public function test_reopening_preserves_rejection_and_requires_explicit_reconsideration(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $rejection = $service->rejectCandidate($owner, $out, $in, 'Synthetic rejection')['id'];
        $this->assertDatabaseCount('p2_transfer_pair_decisions', 1);
        $this->rejectSql(fn () => DB::table('staged_transfer_reconciliations')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $owner->id,
            'outflow_row_id' => $out, 'inflow_row_id' => $in, 'policy_version' => '1',
            'window_days' => 3, 'decided_at' => now(),
        ]));
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/transfers';
        $url = $base.'/'.$rejection.'/reopen-candidate';
        $payload = ['reason' => 'Synthetic reconsideration'];
        $receipt = $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.replayed', false);
        $this->assertStringContainsString('no-store', $receipt->headers->get('Cache-Control'));
        $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->getJson($base.'/'.$rejection)->assertOk()->assertJsonPath('data.current_status', 'reopened');
        $this->assertDatabaseCount('p2_transfer_pair_decisions', 0);
        $this->postJson($base.'/confirm-exact', ['outflow_id' => $out, 'inflow_id' => $in])->assertUnprocessable();
        $this->rejectSql(fn () => DB::table('staged_transfer_reconciliations')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $owner->id,
            'outflow_row_id' => $out, 'inflow_row_id' => $in, 'policy_version' => '1',
            'window_days' => 3, 'decided_at' => now(),
        ]));
        $id = $this->postJson($base.'/confirm-reviewed-exact', ['outflow_id' => $out, 'inflow_id' => $in,
            'reason' => 'Synthetic confirmed reconsideration'])->assertOk()->json('data.id');
        $this->getJson($base.'/'.$rejection)->assertOk()->assertJsonPath('data.current_status', 'superseded')
            ->assertJsonPath('data.subsequent_confirmation_id', $id);
        $this->assertDatabaseCount('staged_transfer_rejections', 1);
        $this->assertDatabaseCount('staged_transfer_reopenings', 1);
        $this->assertDatabaseCount('p2_transfer_pair_decisions', 1);
        $this->assertDatabaseCount('p2_active_movement_reservations', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_versioned_owner_window_controls_confirmation_and_preserves_history(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true, booking: '17/02/2043');
        $service = new StagedTransferReconciliation();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation';
        $pair = ['outflow_id' => $out, 'inflow_id' => $in];
        $this->getJson($base.'/transfer-window')->assertOk()->assertJsonPath('data.version', 0)
            ->assertJsonPath('data.window_days', 3);
        $this->postJson($base.'/transfers/confirm-exact', $pair)->assertUnprocessable();
        $input = ['window_days' => 5, 'expected_version' => 0, 'reason' => 'Synthetic configuration'];
        $configured = $this->postJson($base.'/transfer-window', $input)->assertOk()->assertJsonPath('data.version', 1);
        $configuration = $configured->json('data.id');
        $this->postJson($base.'/transfer-window', $input)->assertOk()->assertJsonPath('data.replayed', true);
        $this->postJson($base.'/transfer-window', array_replace($input, ['window_days' => 9]))->assertUnprocessable();
        try {
            $service->confirmExact($owner, $out, $in, 9);
            $this->fail('Caller-selected window accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('staged_transfer_reconciliations', 0);
        }
        $id = $this->postJson($base.'/transfers/confirm-exact', $pair)->assertOk()->json('data.id');
        $this->assertDatabaseHas('staged_transfer_reconciliations', ['id' => $id,
            'window_days' => 5, 'transfer_window_id' => $configuration]);
        $this->getJson($base.'/transfers/'.$id)->assertOk()->assertJsonPath('data.current_status', 'reconciled');
        $this->postJson($base.'/transfer-window', ['window_days' => 3, 'expected_version' => 1,
            'reason' => 'Synthetic revised policy'])->assertOk()->assertJsonPath('data.version', 2);
        $this->getJson($base.'/transfers/'.$id)->assertOk()->assertJsonPath('data.current_status', 'requires_review')
            ->assertJsonPath('data.blocker', 'window_configuration_changed')->assertJsonPath('data.window_days', 5);
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($base.'/transfer-window')->assertOk()->assertJsonPath('data.version', 0)->assertJsonPath('data.window_days', 3);
        $this->assertDatabaseCount('transfer_window_versions', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_manual_review_routes_require_full_token_and_owned_evidence(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $rejection = $service->rejectCandidate($owner, $out, $in, 'Synthetic rejection')['id'];
        $base = '/api/v1/documents/reconciliation';
        $pair = ['outflow_id' => $out, 'inflow_id' => $in, 'reason' => 'Synthetic review'];
        $commands = [
            ['/transfers/confirm-reviewed-exact', $pair],
            ['/transfers/confirm-residual', $pair + ['classification' => 'other']],
            ['/transfers/reject-candidate', $pair],
            ['/transfers/'.$rejection.'/reopen-candidate', ['reason' => 'Synthetic reopening']],
        ];
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['issue:2fa']);
        foreach ($commands as [$path, $payload]) {
            $response = $this->postJson($base.$path, $payload)->assertForbidden();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->getJson($base.'/transfer-window')->assertForbidden();
        $this->postJson($base.'/transfer-window', ['window_days' => 5, 'expected_version' => 0,
            'reason' => 'Synthetic configuration'])->assertForbidden();
        $this->getJson($base.'/transfers/'.$rejection)->assertForbidden();
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        foreach ($commands as [$path, $payload]) {
            $response = $this->postJson($base.$path, $payload)->assertUnprocessable();
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->getJson($base.'/transfers/'.$rejection)->assertNotFound();
        $this->assertDatabaseCount('staged_transfer_rejections', 1);
        $this->assertDatabaseCount('staged_transfer_reopenings', 0);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 0);
        $this->assertDatabaseCount('transfer_window_versions', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reviewed_residual_invalidation_retains_history_and_reservation(): void
    {
        $owner = User::factory()->create();
        [$out, $document] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true, minor: 699);
        $service = new StagedTransferReconciliation();
        $id = $service->confirmResidual($owner, $out, $in, 'fee', 'Synthetic residual review')['id'];
        $view = new \App\Services\Reconciliation\CurrentTransferDecision();
        $this->assertSame('reconciled', $view->forDecision($owner, $id)['current_status']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $stale = $view->forDecision($owner, $id);
        $this->assertSame('requires_review', $stale['current_status']);
        $this->assertSame('reviewed_residual', $stale['historical_kind']);
        $this->assertSame(-1, $stale['residual_minor']);
        $this->assertFalse($stale['source_current']);
        $this->assertTrue($stale['active_membership']);
        $this->assertDatabaseCount('p2_active_movement_reservations', 2);
        $service->reverse($owner, $id, 'Synthetic reversal');
        $reversed = $view->forDecision($owner, $id);
        $this->assertSame('reversed', $reversed['current_status']);
        $this->assertFalse($reversed['source_current']);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        $this->assertDatabaseCount('transactions', 0);
    }


    public function test_decision_time_evidence_survives_alias_changes_and_reversal_without_backfill(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [$out, $document] = $this->stage($owner, $asset, false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $receipt = $service->confirmExact($owner, $out, $in);
        $id = $receipt['id'];
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $path = '/api/v1/documents/reconciliation/transfers/'.$id.'/evidence';
        $first = $this->getJson($path)->assertOk()->assertJsonPath('data.status', 'captured')
            ->assertJsonPath('data.snapshot.movement_count', 2)
            ->assertJsonPath('data.snapshot.legs.'.$out.'.source_ids', [$out])
            ->assertJsonPath('data.current_validity', null)->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->assertArrayNotHasKey('source_ciphertext_hashes', $first->json('data.snapshot.legs.'.$out));
        [$alias] = $this->stage($owner, $asset, false, '30/04/2043');
        $batch = DB::table('statement_import_rows')->where('id', $alias)->value('statement_import_id');
        (new \App\Services\Reconciliation\StatementOverlapReview())->review($owner, $batch, [$alias => $out], 'Synthetic additional evidence');
        $this->assertTrue($service->confirmExact($owner, $out, $in)['replayed']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $service->reverse($owner, $id, 'Synthetic source invalidation');
        $this->assertSame($first->json('data'), $this->getJson($path)->assertOk()->json('data'));
        $this->rejectSql(fn () => DB::table('staged_transfer_reconciliations')->where('id', $id)
            ->update(['evidence_snapshot' => 'Synthetic invalid replacement']));
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($path)->assertNotFound();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path)->assertForbidden();
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_rejected_candidate_captures_original_scope_without_reserving_legs(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $receipt = (new StagedTransferReconciliation())->rejectCandidate($owner, $out, $in, 'Synthetic refusal');
        $evidence = (new \App\Services\Reconciliation\TransferDecisionEvidence())->forDecision($owner, $receipt['id']);
        $this->assertSame('captured', $evidence['status']);
        $this->assertSame('rejected_candidate', $evidence['snapshot']['kind']);
        $this->assertSame(2, $evidence['snapshot']['movement_count']);
        $this->assertDatabaseCount('staged_transfer_active_legs', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_timeline_cutoff_excludes_later_events_and_does_not_infer_source_validity(): void
    {
        $owner = User::factory()->create();
        [$out, $document] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $t = now()->subMinutes(30)->startOfSecond();
        $this->travelTo($t);
        $rejection = $service->rejectCandidate($owner, $out, $in, 'Synthetic rejection')['id'];
        $this->travelTo($t->copy()->addMinutes(1));
        $reopen = $service->reopenCandidate($owner, $rejection, 'Synthetic reopening')['id'];
        $this->travelTo($t->copy()->addMinutes(2));
        $pair = $service->confirmReviewedExact($owner, $out, $in, 'Synthetic confirmed pair')['id'];
        $this->travelTo($t->copy()->addMinutes(3));
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $this->travelTo($t->copy()->addMinutes(4));
        $reverse = $service->reverse($owner, $pair, 'Synthetic reversal')['id'];
        $this->travelBack();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['*']);
        $path = fn ($id, $time) => '/api/v1/documents/reconciliation/transfers/'.$id.'/timeline?'.http_build_query(['as_of' => $time]);
        $at = fn (int $minutes) => $t->copy()->addMinutes($minutes)->utc()->format('Y-m-d\TH:i:s\Z');
        $this->getJson($path($rejection, $at(-1)))->assertOk()->assertJsonPath('data.status', 'not_recorded')
            ->assertJsonCount(0, 'data.events')->assertJsonPath('data.evidence_status', null);
        $initial = $this->getJson($path($rejection, $at(0)))->assertOk()->assertJsonPath('data.status', 'rejected')
            ->assertJsonCount(1, 'data.events')->assertJsonPath('data.evidence_status', 'captured');
        $this->assertStringContainsString('no-store', $initial->headers->get('Cache-Control'));
        $this->getJson($path($rejection, $at(1)))->assertOk()->assertJsonPath('data.status', 'reopened')
            ->assertJsonCount(2, 'data.events')->assertJsonPath('data.events.1.id', $reopen);
        $this->getJson($path($rejection, $at(2)))->assertOk()->assertJsonPath('data.status', 'superseded')
            ->assertJsonCount(3, 'data.events')->assertJsonPath('data.events.2.id', $pair);
        $this->getJson($path($pair, $at(1)))->assertOk()->assertJsonPath('data.status', 'not_recorded');
        $this->getJson($path($pair, $at(3)))->assertOk()->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.source_validity_as_of', null)->assertJsonPath('data.coverage_as_of', null)
            ->assertJsonPath('data.posting_authority', false)->assertJsonCount(1, 'data.events');
        $this->getJson($path($pair, $at(4)))->assertOk()->assertJsonPath('data.status', 'reversed')
            ->assertJsonPath('data.events.1.id', $reverse);
        foreach (['2020-02-30T12:00:00Z', '2020-01-01', now()->addDay()->toIso8601String()] as $bad) {
            $this->getJson($path($pair, $bad))->assertUnprocessable();
        }
        \Laravel\Sanctum\Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($path($pair, $at(4)))->assertNotFound();
        \Laravel\Sanctum\Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path($pair, $at(4)))->assertForbidden();
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('staged_transfer_rejections', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_transfer_history_rejects_rewrites_deletion_and_backdated_events_but_allows_owner_cascade(): void
    {
        $owner = User::factory()->create();
        [$out] = $this->stage($owner, $this->asset($owner), false);
        [$in] = $this->stage($owner, $this->asset($owner), true);
        $service = new StagedTransferReconciliation();
        $rejection = $service->rejectCandidate($owner, $out, $in, 'Synthetic rejection')['id'];
        $this->rejectSql(fn () => DB::table('staged_transfer_reopenings')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'rejection_id' => $rejection,
            'reason_digest' => str_repeat('a', 64), 'encrypted_reason' => 'Synthetic invalid event',
            'reopened_at' => now()->subDay(),
        ]));
        $reopening = $service->reopenCandidate($owner, $rejection, 'Synthetic reopening')['id'];
        $pair = $service->confirmReviewedExact($owner, $out, $in, 'Synthetic confirmation')['id'];
        $this->rejectSql(fn () => DB::table('staged_transfer_reversals')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'reconciliation_id' => $pair,
            'reason_digest' => str_repeat('a', 64), 'encrypted_reason' => 'Synthetic invalid event',
            'reversed_at' => now()->subDay(),
        ]));
        $reversal = $service->reverse($owner, $pair, 'Synthetic reversal')['id'];
        foreach ([
            ['staged_transfer_rejections', $rejection, 'decided_at'],
            ['staged_transfer_reopenings', $reopening, 'reopened_at'],
            ['staged_transfer_reconciliations', $pair, 'decided_at'],
            ['staged_transfer_reversals', $reversal, 'reversed_at'],
        ] as [$table, $id, $column]) {
            $this->rejectSql(fn () => DB::table($table)->where('id', $id)->update([$column => now()->subDay()]));
            $this->rejectSql(fn () => DB::table($table)->where('id', $id)->delete());
            $this->assertDatabaseHas($table, ['id' => $id]);
        }
        $this->assertDatabaseCount('transactions', 0);
        // Actual database cascade on a synthetic owner only; this does not
        // exercise product-wide storage/file erasure.
        $owner->delete();
        foreach (['staged_transfer_rejections', 'staged_transfer_reopenings', 'staged_transfer_reconciliations',
            'staged_transfer_reversals', 'staged_transfer_active_legs', 'p2_transfer_pair_decisions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }
}
