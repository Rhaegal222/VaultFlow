<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Documents\DocumentRetentionService;
use App\Services\Reconciliation\CurrentStatementCoverage;
use App\Services\Reconciliation\RecordedStatementIntervals;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class StatementCompletenessServiceTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner, ?string $id = null): Asset
    {
        $asset = new Asset(['user_id' => $owner->id, 'name' => 'Synthetic coverage account', 'type' => 'LIQUIDITY']);
        if ($id !== null) {
            $asset->forceFill(['id' => $id]);
        }
        $asset->save();
        return $asset;
    }

    private function stage(User $owner, Asset $asset, string $start, string $end, string $label): void
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $start - $end\nValuta: EUR\nSaldo iniziale: 8,00\nSaldo finale: 7,00\nTotale entrate: 0,00\nTotale uscite: 1,00\n20/02/2044|20/02/2044|$label|1,00|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('coverage.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
    }

    public function test_unknown_and_missing_scope_never_imply_zero_or_complete(): void
    {
        $owner = User::factory()->create();
        $service = new StatementCompletenessService();
        $range = new DateRange('2044-02-01', '2044-02-29');
        foreach ([null, []] as $scope) {
            $result = $service->evaluate($owner, $range, $scope);
            $this->assertFalse($result['scope_known']);
            $this->assertSame('unknown', $result['source_status']);
            $this->assertNull($result['posted_status']);
        }
        $result = $service->evaluate($owner, $range, [$this->asset($owner)->id]);
        $this->assertTrue($result['scope_known']);
        $this->assertSame('unobserved', $result['resolved_status']);
    }

    public function test_every_required_account_must_cover_the_entire_interval(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $service = new StatementCompletenessService();
        $range = new DateRange('2044-02-01', '2044-02-29');
        $this->stage($owner, $a, '01/02/2044', '29/02/2044', 'Synthetic A');
        $missing = $service->evaluate($owner, $range, [$a->id, $b->id]);
        $this->assertSame('partial', $missing['source_status']);
        $this->assertSame('unobserved', $missing['accounts'][$b->id]['source']['status']);
        $this->stage($owner, $b, '01/02/2044', '29/02/2044', 'Synthetic B');
        $full = $service->evaluate($owner, $range, [$b->id, $a->id]);
        $this->assertSame('complete', $full['source_status']);
        $this->assertSame('complete', $full['resolved_status']);
        $this->assertCount(1, $full['accounts'][$a->id]['source_revision_ids']);
        $this->assertNull($full['posted_status']);
        $this->stage($owner, $b, '15/02/2044', '29/02/2044', 'Synthetic conflicting overlap');
        $overlap = $service->evaluate($owner, $range, [$a->id, $b->id]);
        $this->assertSame('complete', $overlap['source_status']);
        $this->assertSame('partial', $overlap['resolved_status']);
        $this->assertSame('partial', $overlap['accounts'][$b->id]['review_required']['status']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_required_scope_excludes_unrelated_account_records_before_projection_limit(): void
    {
        $owner = User::factory()->create();
        $required = $this->asset($owner);
        $excluded = $this->asset($owner);
        $empty = $this->asset($owner);
        $range = new DateRange('2044-02-01', '2044-02-29');
        $service = new StatementCompletenessService();
        $this->stage($owner, $required, '01/02/2044', '29/02/2044', 'Synthetic required scope');
        $this->stage($owner, $excluded, '01/02/2044', '29/02/2044', 'Synthetic excluded scope');
        $expected = $service->evaluate($owner, $range, [$required->id, $empty->id]);
        $this->assertSame('partial', $expected['source_status']);
        $this->assertSame('partial', $expected['resolved_status']);
        $batch = DB::table('statement_imports')->where('asset_id', $excluded->id)->first();
        $row = DB::table('statement_import_rows')->where('statement_import_id', $batch->id)->first();

        // Synthetic structural stress fixture, not a parsed statement or a
        // claim of balance authenticity. Exactly 10000 rows on excluded account.
        DB::insert(<<<'SQL'
INSERT INTO statement_import_rows
    (id, statement_import_id, source_page, source_row, booking_date, amount_minor, encrypted_evidence)
SELECT ('b4000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    ?::uuid, 2, n, '2044-02-20'::date, -1, ?
FROM generate_series(1, 9999) AS series(n)
SQL, [$batch->id, $row->encrypted_evidence]);
        DB::table('statement_imports')->where('id', $batch->id)->update(['row_count' => 10000]);
        $this->assertDatabaseCount('statement_import_rows', 10001);

        $this->assertEquals($expected, $service->evaluate($owner, $range, [$empty->id, $required->id]));
        $single = $service->evaluate($owner, $range, [$required->id]);
        $this->assertSame('complete', $single['source_status']);
        $this->assertSame('complete', $single['resolved_status']);
        $this->assertSame([$required->id], array_keys($single['accounts']));
        $this->assertNull($single['posted_status']);

        // Selected-account limit remains global across the declared scope.
        // Exactly 10000 accepted; 10001 rejected, not truncated or split.
        $large = $service->evaluate($owner, $range, [$excluded->id]);
        $this->assertSame('complete', $large['resolved_status']);
        foreach ([
            fn () => $service->evaluate($owner, $range, [$required->id, $excluded->id]),
            fn () => (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner),
        ] as $overflow) {
            try {
                $overflow();
                $this->fail('Expected bounded projection rejection.');
            } catch (ValidationException $error) {
                $this->assertSame(['statements'], array_keys($error->errors()));
            }
        }
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
    }

    public function test_foreign_account_is_rejected(): void
    {
        $owner = User::factory()->create();
        $foreign = $this->asset(User::factory()->create());
        $this->expectException(ValidationException::class);
        (new StatementCompletenessService())->evaluate($owner, new DateRange('2044-02-01', '2044-02-29'), [$foreign->id]);
    }

    public function test_account_identifier_case_does_not_change_current_coverage(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner, 'abcdef12-3456-4789-8abc-123456789abc');
        $range = new DateRange('2044-02-01', '2044-02-29');
        $this->stage($owner, $account, '01/02/2044', '29/02/2044', 'Synthetic case-invariant coverage');
        $upper = strtoupper($account->id);
        $this->assertNotSame($account->id, $upper);

        $coverage = new CurrentStatementCoverage();
        $canonical = $coverage->forAccount($owner, $account->id, $range);
        $this->assertSame('complete', $canonical['source']['status']);
        $this->assertSame('complete', $canonical['resolved_evidence']['status']);
        $this->assertCount(1, $canonical['source_revision_ids']);
        $this->assertEquals($canonical, $coverage->forAccount($owner, $upper, $range));
        $aggregate = (new StatementCompletenessService())->evaluate($owner, $range, [$upper]);
        $this->assertSame([$account->id], array_keys($aggregate['accounts']));
        $this->assertEquals($canonical, $aggregate['accounts'][$account->id]);
        $this->assertNull($aggregate['posted_status']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_case_variant_of_foreign_account_remains_rejected(): void
    {
        $owner = User::factory()->create();
        $foreign = $this->asset(User::factory()->create(), 'abcdef12-3456-4789-8abc-123456789abc');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new CurrentStatementCoverage())->forAccount($owner, strtoupper($foreign->id),
            new DateRange('2044-02-01', '2044-02-29'));
    }

    public function test_case_variants_cannot_duplicate_required_account_scope(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner, 'abcdef12-3456-4789-8abc-123456789abc');
        $this->expectException(ValidationException::class);
        (new StatementCompletenessService())->evaluate($owner, new DateRange('2044-02-01', '2044-02-29'),
            [$account->id, strtoupper($account->id)]);
    }


    public function test_recorded_intervals_respect_cutoff_without_claiming_historical_validity(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner, 'abcdef12-3456-4789-8abc-123456789abc');
        $range = new DateRange('2044-02-01', '2044-02-29');
        $service = new RecordedStatementIntervals();
        try {
            $this->travelTo(CarbonImmutable::parse('2045-03-04T10:00:00Z'));
            $this->stage($owner, $account, '01/02/2044', '20/02/2044', 'Synthetic first recorded interval');
            $first = DB::table('statement_imports')->where('asset_id', $account->id)->first();
            $this->travelTo(CarbonImmutable::parse('2045-03-05T10:00:00Z'));
            $this->stage($owner, $account, '20/02/2044', '29/02/2044', 'Synthetic late recorded interval');
            $late = DB::table('statement_imports')->where('asset_id', $account->id)->where('id', '!=', $first->id)->first();

            $before = $service->forAccount($owner, $account->id, $range, '2045-03-04T09:59:59Z');
            $this->assertSame([], $before['recorded_import_ids']);
            $this->assertSame('unobserved', $before['recorded_interval_union']['status']);
            $at = $service->forAccount($owner, strtoupper($account->id), $range, '2045-03-04T10:00:00Z');
            $this->assertSame([$first->id], $at['recorded_import_ids']);
            $this->assertEquals([new DateRange('2044-02-01', '2044-02-20')], $at['recorded_interval_union']['covered']);
            $this->assertEquals([new DateRange('2044-02-21', '2044-02-29')], $at['recorded_interval_union']['missing']);
            $this->assertSame('partial', $at['recorded_interval_union']['status']);
            $this->assertEquals($at, $service->forAccount($owner, $account->id, $range, '2045-03-04T11:00:00+01:00'));
            $both = $service->forAccount($owner, $account->id, $range, '2045-03-05T10:00:00Z');
            $ids = [$first->id, $late->id];
            sort($ids, SORT_STRING);
            $this->assertSame($ids, $both['recorded_import_ids']);
            $this->assertSame('complete', $both['recorded_interval_union']['status']);

            // Current source invalidation must not retroactively erase retained
            // recorded receipts or be treated as evidence of past eligibility.
            DB::table('financial_documents')->where('id', $first->financial_document_id)
                ->update(['status' => 'pending', 'validation_status' => 'unvalidated']);
            $this->assertEquals($at, $service->forAccount($owner, $account->id, $range, '2045-03-04T10:00:00Z'));
            foreach ([$before, $at, $both] as $result) {
                $this->assertSame('retained_import_recorded_time_inventory', $result['basis']);
                foreach (['source_validity_as_of', 'source_coverage_as_of', 'resolved_coverage_as_of', 'posted_coverage_as_of'] as $unknown) {
                    $this->assertNull($result[$unknown]);
                }
            }
            $this->assertDatabaseCount('statement_imports', 2);
            $this->assertDatabaseCount('transactions', 0);
            $this->assertDatabaseCount('ledger_postings', 0);
        } finally {
            $this->travelBack();
        }
    }

    public function test_recorded_interval_cutoff_rejects_invalid_or_future_instants(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $range = new DateRange('2044-02-01', '2044-02-29');
        $this->travelTo(CarbonImmutable::parse('2045-03-05T10:00:00Z'));
        try {
            foreach (['2045-03-05', '2045-03-05T09:00:00', '2045-02-29T10:00:00Z',
                '2045-03-05T09:00:00+14:01', '2045-03-05T10:00:01Z', '2045-03-05T09:00:00.1Z'] as $invalid) {
                try {
                    (new RecordedStatementIntervals())->forAccount($owner, $account->id, $range, $invalid);
                    $this->fail('Invalid recorded-time cutoff accepted.');
                } catch (ValidationException $error) {
                    $this->assertSame(['as_of'], array_keys($error->errors()));
                }
            }
        } finally {
            $this->travelBack();
        }
    }

    public function test_recorded_interval_inventory_never_exposes_foreign_accounts(): void
    {
        $owner = User::factory()->create();
        $foreign = $this->asset(User::factory()->create(), 'abcdef12-3456-4789-8abc-123456789abc');
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        (new RecordedStatementIntervals())->forAccount($owner, strtoupper($foreign->id),
            new DateRange('2044-02-01', '2044-02-29'), '2000-01-01T00:00:00Z');
    }


    public function test_retained_intervals_survive_refused_deletion_without_attesting_historical_visibility(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $range = new DateRange('2044-02-01', '2044-02-29');
        $inventory = new RecordedStatementIntervals();
        $retention = app(DocumentRetentionService::class);
        $cutoff = '2045-03-05T10:00:00Z';
        $this->travelTo(CarbonImmutable::parse($cutoff));
        try {
            // Two retained imports in the same recorded second are not a commit order.
            $this->stage($owner, $account, '01/02/2044', '20/02/2044', 'Synthetic same second A');
            $this->stage($owner, $account, '20/02/2044', '29/02/2044', 'Synthetic same second B');
            $imports = DB::table('statement_imports')->where('asset_id', $account->id)->orderBy('id')->get();
            $this->assertCount(2, $imports);
            $this->assertSame($imports[0]->known_at, $imports[1]->known_at);
            $before = $inventory->forAccount($owner, $account->id, $range, $cutoff);
            $this->assertSame($imports->pluck('id')->all(), $before['recorded_import_ids']);
            $this->assertSame('complete', $before['recorded_interval_union']['status']);

            // Simulate an invalidated current state, not a lifecycle command.
            $documentId = $imports[0]->financial_document_id;
            DB::table('financial_documents')->where('id', $documentId)
                ->update(['status' => 'pending', 'validation_status' => 'unvalidated']);
            try {
                $retention->delete($owner, $documentId);
                $this->fail('A document with historical approval was deleted.');
            } catch (HttpExceptionInterface $error) {
                $this->assertSame(409, $error->getStatusCode());
            }
            $this->assertDatabaseHas('financial_documents', ['id' => $documentId, 'status' => 'pending']);

            // Unapproved documents may be removed; the inventory has no claim
            // about records that were never imported or are no longer retained.
            $unapproved = app(DocumentIngestionService::class)->ingest($owner,
                UploadedFile::fake()->createWithContent('unapproved.txt', 'Synthetic unapproved evidence'));
            $retention->delete($owner, $unapproved->id);
            $this->assertDatabaseMissing('financial_documents', ['id' => $unapproved->id]);

            $after = $inventory->forAccount($owner, $account->id, $range, $cutoff);
            $this->assertEquals($before, $after);
            foreach (['source_validity_as_of', 'source_coverage_as_of', 'resolved_coverage_as_of', 'posted_coverage_as_of'] as $unknown) {
                $this->assertNull($after[$unknown]);
            }
            $this->assertDatabaseCount('statement_imports', 2);
            $this->assertDatabaseCount('transactions', 0);
            $this->assertDatabaseCount('ledger_postings', 0);
        } finally {
            $this->travelBack();
        }
    }
}
