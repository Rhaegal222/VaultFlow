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
        $this->assertDatabaseCount('statement_overlap_lineage', 2);
        $this->assertDatabaseHas('statement_overlap_lineage', ['source_row_id' => $rows[0], 'target_row_id' => $baseline[0]]);
        $this->assertDatabaseHas('statement_overlap_lineage', ['source_row_id' => $rows[1], 'target_row_id' => null]);
        $projection = (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner);
        $this->assertCount(3, $projection['movements']);
        $this->assertSame([], $projection['unresolved_import_ids']);
        $this->assertContains($rows[0], $projection['movements'][$baseline[0]]['source_ids']);
        $this->assertArrayNotHasKey($rows[0], $projection['movements']);
        $this->assertArrayHasKey($rows[1], $projection['movements']);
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

    public function test_projection_quarantines_unreviewed_and_invalidated_target_batches(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [$baselineId, $baseline, $document] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $before = $projection->forOwner($owner);
        $this->assertSame([$id], $before['unresolved_import_ids']);
        $this->assertCount(2, $before['movements']);
        (new StatementOverlapReview())->review($owner, $id, [$rows[0] => $baseline[0], $rows[1] => null], 'Synthetic reviewed linkage');
        $this->assertCount(3, $projection->forOwner($owner)['movements']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $after = $projection->forOwner($owner);
        $this->assertSame([$id], $after['unresolved_import_ids']);
        $this->assertSame([], $after['movements']);
        $this->assertArrayNotHasKey($baselineId, $after['imports']);
        $this->assertDatabaseCount('statement_import_rows', 4);
        $foreign = $projection->forOwner(User::factory()->create());
        $this->assertSame([], $foreign['movements']);
        $this->assertSame([], $foreign['imports']);
    }

    public function test_existing_encrypted_review_requires_validated_replay_to_rebuild_lineage(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $mapping = [$rows[0] => $baseline[0], $rows[1] => null];
        $service = new StatementOverlapReview();
        $first = $service->review($owner, $id, $mapping, 'Synthetic verified linkage');
        // Simulate an existing pre-index review after schema migration.
        DB::table('statement_overlap_lineage')->where('review_id', $first['id'])->delete();
        DB::table('statement_overlap_reviews')->where('id', $first['id'])->update(['lineage_recorded_at' => null]);
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $this->assertSame([$id], $projection->forOwner($owner)['unresolved_import_ids']);
        $this->assertTrue($service->review($owner, $id, $mapping, 'Synthetic verified linkage')['replayed']);
        $this->assertSame([], $projection->forOwner($owner)['unresolved_import_ids']);
        $this->assertCount(3, $projection->forOwner($owner)['movements']);
    }


    public function test_coverage_distinguishes_reviewed_overlap_from_source_and_posting(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline, $document] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $coverage = new \App\Services\Reconciliation\CurrentStatementCoverage();
        $range = new \App\Data\Reconciliation\DateRange('2042-01-01', '2042-04-20');
        $before = $coverage->forAccount($owner, $asset->id, $range);
        $this->assertSame('complete', $before['source']['status']);
        $this->assertSame('partial', $before['resolved_evidence']['status']);
        $this->assertSame('partial', $before['review_required']['status']);
        $this->assertNull($before['posted']);
        (new StatementOverlapReview())->review($owner, $id, [$rows[0] => $baseline[0], $rows[1] => null], 'Synthetic reviewed linkage');
        $after = $coverage->forAccount($owner, $asset->id, $range);
        $this->assertSame('complete', $after['resolved_evidence']['status']);
        $this->assertSame('unobserved', $after['review_required']['status']);
        $this->assertSame('partial', $after['staged']['status']);
        $this->assertNull($after['posted']);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $stale = $coverage->forAccount($owner, $asset->id, $range);
        $this->assertSame('unobserved', $stale['resolved_evidence']['status']);
        $this->assertSame('partial', $stale['review_required']['status']);
        $this->assertNull($stale['posted']);
    }


    public function test_required_account_projection_preserves_earlier_transitive_lineage(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $excluded = $this->asset($owner);
        $empty = $this->asset($owner);
        [$baselineId, $baseline, $document] = $this->stage($owner, $account, '01/01/2042', '28/02/2042');
        [$middleId, $middle] = $this->stage($owner, $account, '01/02/2042', '31/03/2042');
        [$lastId, $last] = $this->stage($owner, $account, '01/02/2042', '30/04/2042');
        // Distinct source bytes: ingestion deduplicates content per owner, not account.
        [$excludedId] = $this->stage($owner, $excluded, '01/01/2042', '30/04/2042');
        $review = new StatementOverlapReview();
        $review->review($owner, $middleId, [$middle[0] => $baseline[0], $middle[1] => null], 'Synthetic earlier link');
        $review->review($owner, $lastId, [$last[0] => $middle[0], $last[1] => $middle[1]], 'Synthetic later link');
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $selected = $projection->forAccounts($owner, [$empty->id, $account->id]);
        $this->assertSame($projection->forOwner($owner, $account->id), $selected);
        $this->assertArrayHasKey($baselineId, $selected['imports']);
        $this->assertArrayHasKey($middleId, $selected['imports']);
        $this->assertArrayNotHasKey($excludedId, $selected['imports']);
        $this->assertEqualsCanonicalizing([$baseline[0], $middle[0], $last[0]], $selected['movements'][$baseline[0]]['source_ids']);
        $this->assertSame([], $selected['unresolved_import_ids']);

        // Both ancestors are outside April. They remain essential to resolving
        // the overlapping source that covers April.
        $range = new \App\Data\Reconciliation\DateRange('2042-04-01', '2042-04-30');
        $service = new \App\Services\Reconciliation\StatementCompletenessService();
        $complete = $service->evaluate($owner, $range, [$account->id]);
        $this->assertSame('complete', $complete['source_status']);
        $this->assertSame('complete', $complete['resolved_status']);
        $this->assertCount(1, $complete['accounts'][$account->id]['source_revision_ids']);
        $this->assertNull($complete['posted_status']);
        $missing = $service->evaluate($owner, $range, [$account->id, $empty->id]);
        $this->assertSame('partial', $missing['resolved_status']);
        $this->assertSame('unobserved', $missing['accounts'][$empty->id]['source']['status']);

        // Simulate invalidation of the earlier source, not a lifecycle command.
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $held = $projection->forAccounts($owner, [$account->id]);
        $unresolved = [$middleId, $lastId];
        sort($unresolved, SORT_STRING);
        $this->assertSame($unresolved, $held['unresolved_import_ids']);
        $this->assertSame([], $held['movements']);
        $after = $service->evaluate($owner, $range, [$account->id]);
        $this->assertSame('complete', $after['source_status']);
        $this->assertSame('unobserved', $after['resolved_status']);
        $this->assertSame('complete', $after['accounts'][$account->id]['review_required']['status']);
        $this->assertNull($after['posted_status']);
        $this->assertDatabaseCount('statement_overlap_reviews', 2);
        $this->assertDatabaseCount('statement_import_rows', 8);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
    }

    public function test_explicit_projection_scope_rejects_malformed_duplicate_and_unowned_accounts(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $foreign = $this->asset(User::factory()->create());
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        foreach ([[], ['account' => $account->id], [42], ['invalid'], [$account->id, $account->id],
            [$account->id, $foreign->id], ['abcdef12-3456-4789-8abc-123456789abc'],
            array_fill(0, 101, $account->id)] as $scope) {
            try {
                $projection->forAccounts($owner, $scope);
                $this->fail('Invalid explicit account scope accepted.');
            } catch (ValidationException $error) {
                $this->assertSame(['accounts' => ['A bounded unique set of owned account identifiers is required.']], $error->errors());
            }
        }
        $this->assertSame(['imports' => [], 'movements' => [], 'unresolved_import_ids' => []],
            $projection->forAccounts($owner, [$account->id]));
    }

    public function test_equal_amount_index_substitution_is_not_reviewed_evidence(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $mapping = [$rows[0] => $baseline[0], $rows[1] => null];
        $service = new StatementOverlapReview();
        $service->review($owner, $id, $mapping, 'Synthetic immutable mapping');
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $this->assertCount(3, $projection->forOwner($owner)['movements']);
        // The substitute has identical date/amount/account. Structural validation alone
        // cannot distinguish it from the exact row explicitly selected by the reviewer.
        DB::table('statement_overlap_lineage')->where('source_row_id', $rows[0])
            ->update(['target_row_id' => $baseline[1]]);
        $current = $projection->forOwner($owner);
        $this->assertSame([$id], $current['unresolved_import_ids']);
        $this->assertCount(2, $current['movements']);
        $this->assertSame([$baseline[1]], $current['movements'][$baseline[1]]['source_ids']);
        $this->assertArrayNotHasKey($rows[1], $current['movements']);
        try {
            $service->review($owner, $id, $mapping, 'Synthetic immutable mapping');
            $this->fail('Inconsistent reviewed index accepted on replay.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('statement_overlap_reviews', 1);
            $this->assertDatabaseCount('statement_import_rows', 4);
        }
        $this->assertDatabaseHas('statement_overlap_lineage', ['source_row_id' => $rows[0], 'target_row_id' => $baseline[1]]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_invalid_encrypted_review_fails_closed_without_rebuilding_index(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$id, $rows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        $mapping = [$rows[0] => $baseline[0], $rows[1] => null];
        $service = new StatementOverlapReview();
        $receipt = $service->review($owner, $id, $mapping, 'Synthetic encrypted review');
        DB::table('statement_overlap_reviews')->where('id', $receipt['id'])
            ->update(['encrypted_decisions' => Crypt::encryptString('{"mapping":{},"reason":"Synthetic unrelated review"}')]);
        $current = (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner);
        $this->assertSame([$id], $current['unresolved_import_ids']);
        $this->assertCount(2, $current['movements']);
        $this->expectException(ValidationException::class);
        $service->review($owner, $id, $mapping, 'Synthetic encrypted review');
    }

    public function test_multiple_reviewed_overlaps_resolve_aliases_without_duplicate_roots(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$middle, $middleRows, $middleDocument] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        [$last, $lastRows] = $this->stage($owner, $asset, '01/02/2042', '30/04/2042');
        $service = new StatementOverlapReview();
        $service->review($owner, $middle, [$middleRows[0] => $baseline[0], $middleRows[1] => null], 'Synthetic first overlap');
        // Two different source IDs can resolve to the same economic root.
        try {
            $service->review($owner, $last, [$lastRows[0] => $baseline[0], $lastRows[1] => $middleRows[0]], 'Synthetic duplicate root');
            $this->fail('Two aliases of one root accepted in a single batch.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('statement_overlap_reviews', 1);
        }
        $mapping = [$lastRows[0] => $middleRows[0], $lastRows[1] => $middleRows[1]];
        $this->assertFalse($service->review($owner, $last, $mapping, 'Synthetic second overlap')['replayed']);
        $this->assertTrue($service->review($owner, $last, $mapping, 'Synthetic second overlap')['replayed']);
        $projection = new \App\Services\Reconciliation\CanonicalStatementMovements();
        $current = $projection->forOwner($owner);
        $this->assertSame([], $current['unresolved_import_ids']);
        $this->assertCount(3, $current['movements']);
        $this->assertEqualsCanonicalizing([$baseline[0], $middleRows[0], $lastRows[0]], $current['movements'][$baseline[0]]['source_ids']);
        $this->assertEqualsCanonicalizing([$middleRows[1], $lastRows[1]], $current['movements'][$middleRows[1]]['source_ids']);
        $this->assertSame(-900, array_sum(array_column($current['movements'], 'amount_minor')));
        $this->assertDatabaseCount('statement_import_rows', 6);
        DB::table('financial_documents')->where('id', $middleDocument)->update(['status' => 'pending']);
        $stale = $projection->forOwner($owner);
        $this->assertSame([$last], $stale['unresolved_import_ids']);
        $this->assertCount(2, $stale['movements']);
        $this->assertSame([$baseline[0]], $stale['movements'][$baseline[0]]['source_ids']);
        $this->assertDatabaseCount('statement_import_rows', 6);
        $this->assertDatabaseCount('statement_overlap_reviews', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('23.00', $asset->refresh()->balance);
    }

    public function test_cyclic_reviewed_dependencies_publish_no_partial_batch(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        [, $baseline] = $this->stage($owner, $asset, '01/01/2042', '31/03/2042');
        [$middle, $middleRows] = $this->stage($owner, $asset, '01/02/2042', '20/04/2042');
        [$last, $lastRows] = $this->stage($owner, $asset, '01/02/2042', '30/04/2042');
        $service = new StatementOverlapReview();
        $receipt = $service->review($owner, $middle, [$middleRows[0] => $baseline[0], $middleRows[1] => null], 'Synthetic middle');
        $service->review($owner, $last, [$lastRows[0] => $middleRows[0], $lastRows[1] => null], 'Synthetic last');
        // Simulate inconsistent privileged history, including matching authenticated
        // payload and relational index. The graph must still fail closed.
        $mapping = [$middleRows[0] => $lastRows[0], $middleRows[1] => null];
        ksort($mapping, SORT_STRING);
        $payload = json_encode(['mapping' => $mapping, 'reason' => 'Synthetic cycle'], JSON_THROW_ON_ERROR);
        DB::table('statement_overlap_reviews')->where('id', $receipt['id'])->update([
            'encrypted_decisions' => Crypt::encryptString($payload), 'payload_digest' => hash('sha256', $payload),
        ]);
        DB::table('statement_overlap_lineage')->where('source_row_id', $middleRows[0])->update(['target_row_id' => $lastRows[0]]);
        $result = (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner);
        $this->assertEqualsCanonicalizing([$middle, $last], $result['unresolved_import_ids']);
        $this->assertCount(2, $result['movements']);
        $this->assertArrayNotHasKey($middleRows[1], $result['movements']);
        $this->assertArrayNotHasKey($lastRows[1], $result['movements']);
        $this->assertDatabaseCount('transactions', 0);
    }
}
