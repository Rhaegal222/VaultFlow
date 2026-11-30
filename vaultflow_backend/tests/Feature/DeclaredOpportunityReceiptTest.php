<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\FinancialPlanning\Opportunities\DeclaredOpportunityReceiptReader;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class DeclaredOpportunityReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function packet(User $owner, int $sequence = 1, array $overrides = []): array
    {
        return array_replace([
            'user_id' => $owner->id, 'stream_digest' => str_repeat('a', 64),
            'event_key_digest' => hash('sha256', 'event-'.$sequence),
            'event_digest' => hash('sha256', 'content-'.$sequence),
            'revision_digest' => hash('sha256', 'revision-'.$sequence),
            'sequence' => $sequence, 'state' => 'declared',
            'effective_at' => '2020-01-01T00:00:00Z', 'known_at' => '2020-01-02T00:00:00Z',
            'recorded_at' => '2000-01-01T00:00:00Z', 'available_until' => '2020-01-10T00:00:00Z',
        ], $overrides);
    }

    private function insert(array $packet): void
    {
        DB::table('declared_opportunity_receipts')->insert($packet);
    }

    private function read(User $owner, string $asOf = '2020-01-05', string $recorded = '2099-01-01'): array
    {
        return (new DeclaredOpportunityReceiptReader())->inspect($owner->id, str_repeat('a', 64),
            new DateTimeImmutable($asOf), new DateTimeImmutable('2020-01-05'), new DateTimeImmutable($recorded));
    }

    private function reject(callable $operation): void
    {
        try {
            DB::transaction($operation);
            self::fail('Invalid receipt operation accepted.');
        } catch (QueryException $exception) {
            self::assertContains((string) $exception->getCode(), ['23514', '23505', '23503']);
        }
    }

    public function test_database_clock_owner_scope_and_receipt_cutoff(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->insert($this->packet($owner));
        $receipt = $this->read($owner);
        self::assertSame('declared_available', $receipt['lifecycle_status']);
        self::assertSame('missing', $this->read($other)['lifecycle_status']);
        self::assertSame('missing', $this->read($owner, recorded: '2000-01-02')['lifecycle_status']);
        self::assertNotSame('2000-01-01T00:00:00.000000Z', $receipt['recorded_at']);
        self::assertSame($receipt, $this->read($owner, recorded: $receipt['recorded_at']));
        self::assertFalse($receipt['definition_reconstructed']);
        self::assertFalse($receipt['qualified']);
        self::assertFalse($receipt['action_authority']);
        $this->insert($this->packet($other));
        self::assertSame(1, $this->read($other)['sequence']);
    }

    public function test_expired_latest_and_withdrawal_do_not_fall_back(): void
    {
        $owner = User::factory()->create();
        $this->insert($this->packet($owner));
        $this->insert($this->packet($owner, 2, ['effective_at' => '2020-01-02', 'available_until' => '2020-01-03']));
        self::assertSame('expired', $this->read($owner)['lifecycle_status']);
        $this->insert($this->packet($owner, 3, ['state' => 'withdrawn', 'revision_digest' => null,
            'available_until' => null, 'effective_at' => '2020-01-04']));
        self::assertSame('withdrawn', $this->read($owner)['lifecycle_status']);
        self::assertSame(3, $this->read($owner)['sequence']);
        self::assertSame('declared_available', $this->read($owner, '2020-01-01')['lifecycle_status']);
    }

    public function test_database_rejects_gaps_duplicate_keys_mutations_and_invalid_chronology(): void
    {
        $owner = User::factory()->create();
        $this->reject(fn () => $this->insert($this->packet($owner, 2)));
        $this->insert($this->packet($owner));
        foreach ([
            $this->packet($owner, 3),
            $this->packet($owner, 2, ['event_key_digest' => hash('sha256', 'event-1')]),
            $this->packet($owner, 2, ['revision_digest' => hash('sha256', 'revision-1')]),
            $this->packet($owner, 2, ['effective_at' => '2019-01-01']),
            $this->packet($owner, 2, ['known_at' => '2099-01-01']),
            $this->packet($owner, 2, ['state' => 'withdrawn']),
        ] as $packet) {
            $this->reject(fn () => $this->insert($packet));
        }
        $this->reject(fn () => DB::table('declared_opportunity_receipts')->update(['state' => 'withdrawn']));
        $this->reject(fn () => DB::table('declared_opportunity_receipts')->delete());
        $this->reject(fn () => DB::statement('TRUNCATE declared_opportunity_receipts'));
        $this->assertDatabaseCount('declared_opportunity_receipts', 1);
    }
}
