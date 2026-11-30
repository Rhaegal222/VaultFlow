<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\AI\CaptureDraftFields;
use App\Models\User;
use App\Services\AI\CaptureDraftRegistry;
use App\Services\AI\CaptureDraftReview;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

final class CaptureDraftReviewTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic review device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        $fields = CaptureDraftFields::fromFields([
            'kind' => 'deposit', 'asset_id' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
            'amount_minor' => '321', 'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2024-01-03',
        ]);
        $draft = app(CaptureDraftRegistry::class)->create($owner, $fields, true);
        return [$owner, $pair, $fields, $draft];
    }

    public function test_explicit_review_replays_same_event_without_posting_and_is_revision_bound(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        $review = app(CaptureDraftReview::class);
        $id = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $first = $review->review($owner, $pair['access_token'], $id, 1, $digest, true);
        self::assertTrue($first['review_recorded']);
        self::assertFalse($first['posting_authority']);
        self::assertFalse($first['notification_authority']);
        self::assertSame($first, $review->review($owner, $pair['access_token'], $id, 1, $digest, true));
        $this->assertDatabaseCount('capture_draft_review_events', 1);
        $next = app(CaptureDraftRegistry::class)->revise($owner, $id, 1, $fields, true);
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $id, 1, $digest, true));
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $id, 2, $digest, true));
        $second = $review->review($owner, $pair['access_token'], $id, 2, $next['payload_digest'], true);
        self::assertSame($first['proposed_operation_key'], $second['proposed_operation_key']);
        $this->assertDatabaseCount('capture_draft_review_events', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
    }

    public function test_revocation_is_durable_and_review_cannot_override_it(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        $review = app(CaptureDraftReview::class);
        $id = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $review->review($owner, $pair['access_token'], $id, 1, $digest, true);
        $revoke = $review->revokeConsent($owner, $pair['access_token'], $id, 1, $digest);
        self::assertSame('consent_revoked', $revoke['event']);
        self::assertFalse($revoke['posting_authority']);
        self::assertSame($revoke, $review->revokeConsent($owner, $pair['access_token'], $id, 1, $digest));
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $id, 1, $digest, true));
        $this->assertDatabaseCount('capture_draft_review_events', 2);
        $this->assertDatabaseCount('ledger_postings', 0);
    }

    public function test_missing_review_wrong_digest_incomplete_and_foreign_draft_are_denied(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        [$other, $otherPair] = $this->fixture();
        $review = app(CaptureDraftReview::class);
        $id = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $id, 1, $digest, 'true'));
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $id, 1, str_repeat('a', 64), true));
        $this->reject(fn () => $review->review($other, $otherPair['access_token'], $id, 1, $digest, true));
        $incomplete = app(CaptureDraftRegistry::class)->create($owner, CaptureDraftFields::fromFields([]), true);
        $this->reject(fn () => $review->review($owner, $pair['access_token'], $incomplete['draft_id'], 1, $incomplete['payload_digest'], true));
        $this->assertDatabaseCount('capture_draft_review_events', 0);
    }

    public function test_revoked_access_session_cannot_record_review(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        app(DeviceSessionService::class)->revokeCurrentFamily($owner);
        $this->expectException(AuthenticationException::class);
        app(CaptureDraftReview::class)->review($owner, $pair['access_token'], $draft['draft_id'], 1, $draft['payload_digest'], true);
    }

    public function test_recorded_event_cannot_be_updated(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        app(CaptureDraftReview::class)->review($owner, $pair['access_token'], $draft['draft_id'], 1, $draft['payload_digest'], true);
        $this->expectException(QueryException::class);
        DB::table('capture_draft_review_events')->where('draft_id', $draft['draft_id'])->update(['payload_digest' => str_repeat('b', 64)]);
    }

    public function test_capture_mutations_share_the_persisted_owner_first_lock_order(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        $registry = app(CaptureDraftRegistry::class);
        $review = app(CaptureDraftReview::class);
        $id = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $this->assertLockOrder(
            fn () => $registry->create($owner, $fields, true),
            ['users'],
        );
        $this->assertLockOrder(
            fn () => $review->review($owner, $pair['access_token'], $id, 1, $digest, true),
            ['users', 'device_sessions', 'personal_access_tokens', 'capture_drafts'],
        );
        $this->assertLockOrder(
            fn () => $review->revokeConsent($owner, $pair['access_token'], $id, 1, $digest),
            ['users', 'device_sessions', 'personal_access_tokens', 'capture_drafts'],
        );
        $this->assertLockOrder(
            fn () => $registry->revise($owner, $id, 1, $fields, true),
            ['users', 'capture_drafts'],
        );
        $this->assertDatabaseCount('ledger_postings', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_confirmation_snapshot_requires_current_review_consent_and_explicit_confirmation(): void
    {
        [$owner, $pair, $fields, $draft] = $this->fixture();
        [$other, $otherPair] = $this->fixture();
        $review = app(CaptureDraftReview::class);
        $id = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $lock = fn (mixed $explicit = true) => DB::transaction(
            fn () => $review->lockForConfirmation($owner, $pair['access_token'], $id, 1, $digest, $explicit),
        );

        $this->reject(fn () => $lock());
        $review->review($owner, $pair['access_token'], $id, 1, $digest, true);
        $this->reject(fn () => $lock('true'));
        $this->reject(fn () => DB::transaction(fn () => $review->lockForConfirmation(
            $other, $otherPair['access_token'], $id, 1, $digest, true,
        )));
        $this->reject(fn () => DB::transaction(fn () => $review->lockForConfirmation(
            $owner, $pair['access_token'], $id, 1, str_repeat('b', 64), true,
        )));
        $snapshot = $lock();
        self::assertSame($draft['fields'], $snapshot['fields']);
        self::assertSame($digest, $snapshot['payload_digest']);
        self::assertFalse($snapshot['posting_authority']);
        self::assertFalse($snapshot['notification_authority']);
        self::assertNotEmpty($snapshot['confirmation_session_id']);
        self::assertGreaterThan(0, $snapshot['confirmation_session_generation']);
        $this->assertLockOrder(fn () => $lock(), ['users', 'device_sessions', 'personal_access_tokens', 'capture_drafts']);

        $review->revokeConsent($owner, $pair['access_token'], $id, 1, $digest);
        $this->reject(fn () => $lock());
        $next = app(CaptureDraftRegistry::class)->revise($owner, $id, 1, $fields, true);
        $this->reject(fn () => $lock());
        $this->reject(fn () => DB::transaction(fn () => $review->lockForConfirmation(
            $owner, $pair['access_token'], $id, 2, $next['payload_digest'], true,
        )));
        $review->review($owner, $pair['access_token'], $id, 2, $next['payload_digest'], true);
        app(DeviceSessionService::class)->revokeCurrentFamily($owner);
        try {
            DB::transaction(fn () => $review->lockForConfirmation(
                $owner, $pair['access_token'], $id, 2, $next['payload_digest'], true,
            ));
            self::fail('Revoked session accepted.');
        } catch (AuthenticationException) {
            self::assertTrue(true);
        }
        $this->assertDatabaseCount('capture_draft_review_events', 3);
        $this->assertDatabaseCount('ledger_postings', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_review_event_digest_must_reference_exact_revision_at_database_boundary(): void
    {
        [$owner, $pair, , $draft] = $this->fixture();
        app(CaptureDraftReview::class)->review($owner, $pair['access_token'], $draft['draft_id'], 1, $draft['payload_digest'], true);
        $event = (array) DB::table('capture_draft_review_events')->where('draft_id', $draft['draft_id'])->first();
        $event['kind'] = 'consent_revoked';
        $event['payload_digest'] = str_repeat('b', 64);
        try {
            DB::transaction(fn () => DB::table('capture_draft_review_events')->insert($event));
            self::fail('Mismatched digest accepted.');
        } catch (QueryException $exception) {
            self::assertSame('23503', (string) $exception->getCode());
        }
        $this->assertDatabaseCount('capture_draft_review_events', 1);
    }

    public function test_capture_reference_keys_support_exact_composite_foreign_keys(): void
    {
        [$owner, $pair, , $draft] = $this->fixture();
        [$other] = $this->fixture();
        app(CaptureDraftReview::class)->review($owner, $pair['access_token'], $draft['draft_id'], 1, $draft['payload_digest'], true);
        DB::statement(<<<'SQL'
            CREATE TEMP TABLE capture_reference_probe (
                user_id bigint NOT NULL, draft_id uuid NOT NULL, revision integer NOT NULL,
                kind varchar(16) NOT NULL CHECK (kind = 'reviewed'), digest char(64) NOT NULL,
                FOREIGN KEY (user_id, draft_id) REFERENCES capture_drafts(user_id, id),
                FOREIGN KEY (draft_id, revision, digest) REFERENCES capture_draft_revisions(draft_id, revision, payload_digest),
                FOREIGN KEY (draft_id, revision, kind, digest) REFERENCES capture_draft_review_events(draft_id, revision, kind, payload_digest)
            ) ON COMMIT DROP
            SQL);
        $row = ['user_id' => $owner->id, 'draft_id' => $draft['draft_id'], 'revision' => 1,
            'kind' => 'reviewed', 'digest' => $draft['payload_digest']];
        DB::table('capture_reference_probe')->insert($row);
        foreach ([
            ['user_id' => $other->id],
            ['revision' => 2],
            ['digest' => str_repeat('c', 64)],
        ] as $changes) {
            try {
                DB::transaction(fn () => DB::table('capture_reference_probe')->insert(array_replace($row, $changes)));
                self::fail('Invalid composite relationship accepted.');
            } catch (QueryException $exception) {
                self::assertSame('23503', (string) $exception->getCode());
            }
        }
        self::assertSame(1, DB::table('capture_reference_probe')->count());
        DB::statement('DROP TABLE capture_reference_probe');
    }

    private function assertLockOrder(callable $operation, array $expected): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $operation();
            $locked = [];
            foreach (DB::getQueryLog() as $query) {
                if (preg_match('/\bfrom "([a-z_]+)".*\bfor update\b/i', $query['query'], $parts)) {
                    $locked[] = $parts[1];
                }
            }
            self::assertSame($expected, $locked);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function reject(callable $attempt): void
    {
        try {
            $attempt();
            self::fail('Invalid review accepted.');
        } catch (ValidationException $exception) {
            self::assertArrayHasKey('capture', $exception->errors());
        }
    }
}
