<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\AI\CaptureDraftFields;
use App\Models\User;
use App\Services\AI\CaptureDraftRegistry;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Tests\TestCase;

final class CaptureDraftRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_and_zero_are_distinct_and_no_authority_is_inferred(): void
    {
        $registry = app(CaptureDraftRegistry::class);
        $owner = User::factory()->create();
        $draft = $registry->create($owner, CaptureDraftFields::fromFields([]), true);
        self::assertNull($draft['fields']['amount_minor']);
        self::assertNull($draft['fields']['booked_on']);
        self::assertNull($draft['fields']['kind']);
        self::assertFalse($draft['complete_positive_shape']);
        $next = $registry->revise($owner, $draft['draft_id'], 1, CaptureDraftFields::fromFields(['amount_minor' => '0']), true);
        self::assertSame('0', $next['fields']['amount_minor']);
        self::assertSame(2, $next['draft_revision']);
        self::assertNotSame($draft['payload_digest'], $next['payload_digest']);
        self::assertSame($draft, $registry->read($owner, $draft['draft_id'], 1));
        self::assertSame($next, $registry->read($owner, $draft['draft_id'], 2));
        foreach (['review_verified', 'posting_authority', 'notification_authority'] as $flag) {
            self::assertFalse($next[$flag]);
        }
        $this->assertDatabaseCount('capture_draft_revisions', 2);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_complete_shape_is_not_owner_account_verification_or_review(): void
    {
        $owner = User::factory()->create();
        $fields = CaptureDraftFields::fromFields([
            'kind' => 'withdrawal', 'asset_id' => '11111111-2222-4333-8444-555555555555',
            'amount_minor' => '123', 'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2024-02-29',
        ]);
        $result = app(CaptureDraftRegistry::class)->create($owner, $fields, true);
        self::assertTrue($result['complete_positive_shape']);
        self::assertFalse($result['posting_authority']);
        self::assertFalse($result['review_verified']);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_untyped_or_invented_fields_are_rejected_without_echoing_input(): void
    {
        foreach ([['amount_minor' => 2], ['amount_minor' => '01'], ['amount_minor' => '-1'],
            ['amount_minor' => '9223372036854775808'], ['booked_on' => '2025-02-29'],
            ['scale' => '2'], ['scale' => 19], ['currency' => 'eur'], ['kind' => 'transfer'],
            ['confidence' => 1], ['asset_id' => []]] as $bad) {
            try {
                CaptureDraftFields::fromFields($bad);
                self::fail('Malformed candidate accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertSame('Invalid capture draft field shape.', $exception->getMessage());
            }
        }
        $this->assertDatabaseCount('capture_drafts', 0);
    }

    public function test_consent_owner_and_stale_revision_are_required(): void
    {
        $registry = app(CaptureDraftRegistry::class);
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $fields = CaptureDraftFields::fromFields([]);
        $draft = $registry->create($owner, $fields, true);
        $id = $draft['draft_id'];
        $registry->revise($owner, $id, 1, $fields, true);
        foreach ([
            fn () => $registry->create($owner, $fields, 'true'),
            fn () => $registry->read($other, $id, 1),
            fn () => $registry->revise($other, $id, 2, $fields, true),
            fn () => $registry->revise($owner, $id, 2, $fields, false),
            fn () => $registry->revise($owner, $id, 1, $fields, true),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('Invalid request accepted.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('capture', $exception->errors());
            }
        }
        $this->assertDatabaseCount('capture_drafts', 1);
        $this->assertDatabaseCount('capture_draft_revisions', 2);
    }

    public function test_deleted_persisted_owner_cannot_create_or_revise_draft(): void
    {
        $registry = app(CaptureDraftRegistry::class);
        $owner = User::factory()->create();
        $fields = CaptureDraftFields::fromFields([]);
        $draft = $registry->create($owner, $fields, true);
        $staleOwner = User::query()->findOrFail($owner->id);
        $owner->delete();

        foreach ([
            fn () => $registry->create($staleOwner, $fields, true),
            fn () => $registry->revise($staleOwner, $draft['draft_id'], 1, $fields, true),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('Deleted owner accepted.');
            } catch (ValidationException $exception) {
                self::assertArrayHasKey('capture', $exception->errors());
            }
        }
        $this->assertDatabaseCount('capture_drafts', 0);
        $this->assertDatabaseCount('capture_draft_revisions', 0);
    }

    public function test_database_rejects_revision_update(): void
    {
        $owner = User::factory()->create();
        $draft = app(CaptureDraftRegistry::class)->create($owner, CaptureDraftFields::fromFields([]), true);
        $this->expectException(QueryException::class);
        DB::table('capture_draft_revisions')->where('draft_id', $draft['draft_id'])->update(['payload_digest' => str_repeat('a', 64)]);
    }
}
