<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\RecordedStatementIntervals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class RecordedStatementIntervalsLimitTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic inventory account', 'type' => 'LIQUIDITY']);
    }

    private function importId(int $n): string
    {
        return sprintf('a3000000-0000-4000-8000-%012d', $n);
    }

    /**
     * Seed only retained metadata in the real migrated test database, in
     * bounded set-based statements. Not an ingestion or approval fixture:
     * deliberately no payload interpretation, movement, review or posting.
     */
    private function seedMetadata(User $owner, Asset $account, int $first, int $last,
        string $start, string $end, string $known): void
    {
        DB::insert(<<<'SQL'
INSERT INTO financial_documents
    (id, user_id, content_hash, size_bytes, mime_type, source, type, status, validation_status, encrypted_content, revision)
SELECT ('a1000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    ?, lpad(n::text, 64, '0'), 1, 'text/plain', 'upload', 'bank_statement', 'pending', 'unvalidated', 'synthetic metadata only', 1
FROM generate_series(?::integer, ?::integer) AS series(n)
SQL, [$owner->id, $first, $last]);

        DB::insert(<<<'SQL'
INSERT INTO document_extractions
    (id, financial_document_id, revision, parser_id, parser_version, payload, created_at)
SELECT ('a2000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    ('a1000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    1, 'synthetic', '1', 'synthetic metadata only', '2045-03-04 10:00:00'::timestamp
FROM generate_series(?::integer, ?::integer) AS series(n)
SQL, [$first, $last]);

        DB::insert(<<<'SQL'
INSERT INTO statement_imports
    (id, user_id, asset_id, financial_document_id, document_extraction_id,
     payload_digest, currency, currency_scale, period_start, period_end, status, row_count, known_at)
SELECT ('a3000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    ?, ?::uuid,
    ('a1000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    ('a2000000-0000-4000-8000-' || lpad(n::text, 12, '0'))::uuid,
    lpad(n::text, 64, '0'), 'EUR', 2, ?::date, ?::date, 'staged', 0, ?::timestamptz
FROM generate_series(?::integer, ?::integer) AS series(n)
SQL, [$owner->id, $account->id, $start, $end, $known, $first, $last]);
    }

    public function test_recorded_inventory_accepts_exact_limit_and_rejects_one_more_without_partial_result(): void
    {
        $owner = User::factory()->create();
        $account = $this->asset($owner);
        $otherAccount = $this->asset($owner);
        $foreignOwner = User::factory()->create();
        $foreign = $this->asset($foreignOwner);
        $range = new DateRange('2044-02-01', '2044-02-29');
        $cutoff = '2045-03-04T10:00:00Z';
        $this->travelTo(\Carbon\CarbonImmutable::parse('2045-03-05T10:00:00Z'));
        try {
            // The final eligible ID supplies the missing interval, making
            // truncation observable in both the exact ID list and the union.
            $this->seedMetadata($owner, $account, 1, 9999, '2044-02-01', '2044-02-20', $cutoff);
            $this->seedMetadata($owner, $account, 10000, 10000, '2044-02-21', '2044-02-29', $cutoff);
            // Nonintersecting, after cutoff, different account and foreign owner
            // must all be filtered BEFORE the 10000+1 bound is applied.
            $this->seedMetadata($owner, $account, 10001, 10001, '2044-03-01', '2044-03-01', $cutoff);
            $this->seedMetadata($owner, $account, 10002, 10002, '2044-02-01', '2044-02-29', '2045-03-04T10:00:01Z');
            $this->seedMetadata($owner, $otherAccount, 10003, 10003, '2044-02-01', '2044-02-29', $cutoff);
            $this->seedMetadata($foreignOwner, $foreign, 10004, 10004, '2044-02-01', '2044-02-29', $cutoff);

            $service = new RecordedStatementIntervals();
            $exact = $service->forAccount($owner, $account->id, $range, $cutoff);
            $expected = array_map(fn (int $n): string => $this->importId($n), range(1, 10000));
            $this->assertSame($expected, $exact['recorded_import_ids']);
            $this->assertSame('retained_import_recorded_time_inventory', $exact['basis']);
            $this->assertSame('complete', $exact['recorded_interval_union']['status']);
            $this->assertEquals([$range], $exact['recorded_interval_union']['covered']);
            $this->assertSame([], $exact['recorded_interval_union']['missing']);
            foreach (['source_validity_as_of', 'source_coverage_as_of', 'resolved_coverage_as_of', 'posted_coverage_as_of'] as $axis) {
                $this->assertNull($exact[$axis]);
            }
            $this->assertSame([$this->importId(10003)], $service->forAccount($owner, $otherAccount->id, $range, $cutoff)['recorded_import_ids']);

            // At a later cutoff the previously excluded late receipt alone
            // is enough to overflow. At the original cutoff it stays excluded.
            $this->assertOverflow($service, $owner, $account, $range, '2045-03-04T10:00:01Z');
            $this->assertEquals($exact, $service->forAccount($owner, $account->id, $range, $cutoff));

            $this->seedMetadata($owner, $account, 10005, 10005, '2044-02-29', '2044-02-29', $cutoff);
            $this->assertOverflow($service, $owner, $account, $range, $cutoff);
            $this->assertDatabaseCount('statement_imports', 10005);
            $this->assertDatabaseCount('document_reviews', 0);
            $this->assertDatabaseCount('statement_import_rows', 0);
            $this->assertDatabaseCount('transactions', 0);
            $this->assertDatabaseCount('ledger_postings', 0);
        } finally {
            $this->travelBack();
        }
    }

    private function assertOverflow(RecordedStatementIntervals $service, User $owner, Asset $account,
        DateRange $range, string $cutoff): void
    {
        try {
            $service->forAccount($owner, $account->id, $range, $cutoff);
            $this->fail('Overflow must not return any partial inventory.');
        } catch (ValidationException $error) {
            $this->assertSame(['statements' => ['Recorded import scope exceeds the supported limit.']], $error->errors());
        }
    }
}
