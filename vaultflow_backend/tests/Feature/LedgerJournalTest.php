<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OverflowException;
use Tests\TestCase;

final class LedgerJournalTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '77.31']);
    }

    private function command(string $key, LedgerOperation $kind, Asset $asset, int $minor, string $date = '2025-02-01', ?Asset $counter = null, ?int $expected = null, string $currency = 'EUR', int $scale = 2): ManualLedgerCommand
    {
        return new ManualLedgerCommand($key, $kind, $asset->id, new MinorAmount($minor, $currency, $scale), $date, $counter?->id, $expected);
    }

    public function test_capture_candidate_is_strict_owner_bound_and_never_posts(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = $this->asset($owner);
        $foreign = $this->asset($other);
        $unopened = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 83));
        $journal->post($other, $this->command('open', LedgerOperation::Opening, $foreign, 19));
        $service = app(\App\Services\Accounting\CapturePostingCandidate::class);
        $draft = (string) \Illuminate\Support\Str::uuid();
        $fields = ['kind' => 'withdrawal', 'asset_id' => $asset->id, 'amount_minor' => '13',
            'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2025-02-02'];
        $candidate = $service->inspect($owner, $draft, 1, $fields);
        self::assertSame($fields, $candidate['fields']);
        self::assertFalse($candidate['review_verified']);
        self::assertFalse($candidate['posting_authority']);
        self::assertFalse($candidate['notification_authority']);
        self::assertSame($candidate, $service->inspect($owner, $draft, 1, array_reverse($fields, true)));
        self::assertNotSame($candidate['candidate_digest'], $service->inspect($owner, $draft, 2, $fields)['candidate_digest']);
        self::assertNotSame($candidate['candidate_digest'], $service->inspect($owner, (string) \Illuminate\Support\Str::uuid(), 1, $fields)['candidate_digest']);
        foreach ([
            ['kind' => 'deposit'], ['amount_minor' => '14'], ['booked_on' => '2025-02-03'],
        ] as $change) {
            self::assertNotSame($candidate['candidate_digest'], $service->inspect($owner, $draft, 1, array_replace($fields, $change))['candidate_digest']);
        }
        foreach ([
            ['amount_minor' => null], ['amount_minor' => '0'], ['amount_minor' => '013'],
            ['amount_minor' => '-13'], ['amount_minor' => 13], ['amount_minor' => 0.13],
            ['amount_minor' => '9223372036854775808'], ['booked_on' => '2025-02-30'],
            ['booked_on' => null], ['booked_on' => '9999-12-31'],
            ['currency' => 'USD'], ['scale' => 0], ['scale' => '2'],
            ['kind' => 'transfer'], ['kind' => 'opening'], ['kind' => 'set'],
            ['asset_id' => $foreign->id], ['asset_id' => $unopened->id], ['confidence' => 1],
        ] as $change) {
            try {
                $service->inspect($owner, $draft, 1, array_replace($fields, $change));
                self::fail('Invalid capture field accepted.');
            } catch (ValidationException $error) {
                self::assertArrayHasKey('capture', $error->errors());
            }
        }
        foreach ([
            fn () => $service->inspect($owner, $draft, 0, $fields),
            fn () => $service->inspect($owner, 'invalid', 1, $fields),
            fn () => $service->inspect($other, $draft, 1, $fields),
            fn () => $service->inspect($owner, $draft, 1, array_diff_key($fields, ['booked_on' => true])),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid capture identity or incomplete input accepted.');
            } catch (ValidationException $error) {
                self::assertArrayHasKey('capture', $error->errors());
            }
        }
        self::assertSame(83, $journal->balance($owner, $asset->id)->minor);
        self::assertSame(19, $journal->balance($other, $foreign->id)->minor);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_posting_sources', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reserved_capture_namespace_is_denied_before_generic_posting_or_replay(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $opening = $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 83));
        $key = 'capture.v1:'.str_repeat('a', 64);
        $movementId = (string) \Illuminate\Support\Str::uuid();
        $revisionId = (string) \Illuminate\Support\Str::uuid();
        $command = $this->command($key, LedgerOperation::Deposit, $asset, 13);
        $request = new \App\Data\Reconciliation\PostingRequest(
            (int) $owner->id, $movementId, $revisionId, $key, str_repeat('b', 64),
        );

        foreach ([
            fn () => $journal->post($owner, $command),
            fn () => $journal->post($owner, $this->command('capture.v1:other', LedgerOperation::Deposit, $asset, 13)),
            fn () => $journal->prepareReconciledTransfer($owner, $movementId, $key),
            fn () => $journal->prepareStatementMovement($owner, $movementId, $key),
            fn () => $journal->postStatementMovement($request),
            fn () => $journal->reverse($owner, $opening->postingId, $key, '2025-02-02', 'Synthetic reversal'),
            fn () => $journal->reverseInvalidated($owner, $opening->postingId, $key, '2025-02-02', 'Synthetic correction'),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('Reserved capture namespace accepted by generic journal.');
            } catch (ValidationException $error) {
                self::assertSame(
                    ['Reserved capture operation key requires the dedicated confirmation contract.'],
                    $error->errors()['ledger'],
                );
            }
        }

        self::assertSame(83, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->assertDatabaseCount('ledger_posting_sources', 0);
        $this->assertDatabaseCount('transactions', 0);

        // A post-migration orphan is denied at the deferred constraint boundary.
        $draftId = (string) \Illuminate\Support\Str::uuid();
        $key = 'capture.v1:'.hash('sha256', json_encode([1, 'capture_posting_operation',
            (int) $owner->id, $draftId], JSON_THROW_ON_ERROR));
        $command = $this->command($key, LedgerOperation::Deposit, $asset, 13);
        $posting = [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id, 'operation_key' => $key,
            'payload_digest' => $command->digest(), 'kind' => 'deposit',
            'asset_id' => $asset->id, 'delta_minor' => 13,
            'currency' => 'EUR', 'currency_scale' => 2,
            'booked_on' => '2025-02-01', 'effective_on' => '2025-02-01',
            'provenance' => 'manual_declared', 'contract_version' => 1,
        ];
        try {
            DB::transaction(function () use ($posting): void {
                DB::table('ledger_postings')->insert($posting);
                DB::statement('SET CONSTRAINTS ledger_capture_receipt_required IMMEDIATE');
            });
            self::fail('Unbound capture posting accepted.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
        }
        $this->assertDatabaseCount('ledger_postings', 1);

        // Synthetic relational fixture only, NOT an authenticated confirmation.
        $fields = \App\Data\AI\CaptureDraftFields::fromFields([
            'kind' => 'deposit', 'asset_id' => $asset->id, 'amount_minor' => '13',
            'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2025-02-01',
        ]);
        // The registry derives a server ID; use that identity and digest for the real FK targets.
        $draft = app(\App\Services\AI\CaptureDraftRegistry::class)->create($owner, $fields, true);
        $draftId = $draft['draft_id'];
        $digest = $draft['payload_digest'];
        $session = (string) \Illuminate\Support\Str::uuid();
        DB::table('capture_draft_review_events')->insert([
            'draft_id' => $draftId, 'revision' => 1, 'kind' => 'reviewed',
            'payload_digest' => $digest, 'device_session_id' => $session,
            'device_generation' => 1, 'recorded_at' => now(),
        ]);
        $key = 'capture.v1:'.hash('sha256', json_encode([1, 'capture_posting_operation',
            (int) $owner->id, $draftId], JSON_THROW_ON_ERROR));
        $command = $this->command($key, LedgerOperation::Deposit, $asset, 13);
        $posting['operation_key'] = $key;
        $posting['payload_digest'] = $command->digest();
        DB::table('ledger_postings')->insert($posting);
        $receipt = [
            'user_id' => $owner->id, 'draft_id' => $draftId, 'revision' => 1,
            'review_kind' => 'reviewed', 'draft_digest' => $digest,
            'candidate_digest' => str_repeat('c', 64), 'operation_key' => $key,
            'journal_digest' => $command->digest(), 'posting_id' => $posting['id'],
            'confirmed_at' => now(), 'contract_version' => 1,
            'confirmation_session_id' => $session, 'confirmation_session_generation' => 1,
        ];
        foreach ([
            ['draft_digest' => str_repeat('d', 64)],
            ['journal_digest' => str_repeat('e', 64)],
            ['operation_key' => 'capture.v1:'.str_repeat('f', 64)],
            ['review_kind' => 'consent_revoked'],
        ] as $invalid) {
            try {
                DB::transaction(fn () => DB::table('capture_confirmation_receipts')->insert(array_replace($receipt, $invalid)));
                self::fail('Invalid capture receipt linkage accepted.');
            } catch (QueryException $error) {
                self::assertContains((string) $error->getCode(), ['23503', '23514']);
            }
        }
        DB::table('capture_confirmation_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_capture_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_capture_receipt_required DEFERRED');
        $this->assertDatabaseCount('capture_confirmation_receipts', 1);

        foreach ([
            fn () => DB::table('capture_confirmation_receipts')->update(['candidate_digest' => str_repeat('f', 64)]),
            fn () => DB::table('capture_confirmation_receipts')->delete(),
            fn () => DB::statement('TRUNCATE capture_confirmation_receipts'),
        ] as $mutation) {
            try {
                DB::transaction($mutation);
                self::fail('Capture receipt mutation accepted.');
            } catch (QueryException $error) {
                self::assertSame('23514', (string) $error->getCode());
            }
        }
        try {
            $journal->post($owner, $command);
            self::fail('Bound capture key was adopted by generic replay.');
        } catch (ValidationException $error) {
            self::assertSame(
                ['Reserved capture operation key requires the dedicated confirmation contract.'],
                $error->errors()['ledger'],
            );
        }
        self::assertSame(96, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('transactions', 0);

        $ordinary = $this->command('ordinary.capture.v1:example', LedgerOperation::Deposit, $asset, 2);
        $first = $journal->post($owner, $ordinary);
        $replay = $journal->post($owner, $ordinary);
        self::assertFalse($first->replayed);
        self::assertTrue($replay->replayed);
        self::assertSame($first->postingId, $replay->postingId);
        self::assertSame(98, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('ledger_postings', 3);
    }

    public function test_capture_receipt_migration_rejects_historical_unbound_key_without_adoption(): void
    {
        $migration = require database_path('migrations/2026_11_30_233200_create_capture_confirmation_receipts.php');
        $migration->down();
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        app(LedgerJournal::class)->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 41));
        $key = 'capture.v1:'.str_repeat('a', 64);
        DB::table('ledger_postings')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(), 'user_id' => $owner->id,
            'operation_key' => $key, 'payload_digest' => str_repeat('b', 64), 'kind' => 'deposit',
            'asset_id' => $asset->id, 'delta_minor' => 17, 'currency' => 'EUR', 'currency_scale' => 2,
            'booked_on' => '2025-02-01', 'effective_on' => '2025-02-01',
            'provenance' => 'manual_declared', 'contract_version' => 1,
        ]);
        try {
            DB::transaction(fn () => $migration->up());
            self::fail('Migration adopted a historical reserved key.');
        } catch (QueryException $error) {
            self::assertSame('23514', (string) $error->getCode());
            self::assertStringContainsString('Existing reserved capture key requires explicit review', $error->getMessage());
        }
        $this->assertDatabaseHas('ledger_postings', ['operation_key' => $key, 'delta_minor' => 17]);
        self::assertSame(58, app(LedgerJournal::class)->balance($owner, $asset->id)->minor);
        // RefreshDatabase rolls this entire test (including its DDL) back.
    }

    public function test_explicit_opening_exact_transfer_set_and_historical_projection(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        self::assertNull($journal->balance($owner, $a->id));
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 381));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        self::assertSame(0, $journal->balance($owner, $b->id)->minor);
        $journal->post($owner, $this->command('deposit', LedgerOperation::Deposit, $a, 27));
        $journal->post($owner, $this->command('withdraw', LedgerOperation::Withdrawal, $a, 13));
        $transfer = $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 119, '2025-02-02', $b));
        self::assertSame(395, $journal->balance($owner, $a->id)->minor + $journal->balance($owner, $b->id)->minor);
        self::assertSame(276, $journal->balance($owner, $a->id)->minor);
        self::assertSame(119, $journal->balance($owner, $b->id)->minor);
        self::assertSame(395, $journal->balance($owner, $a->id, '2025-02-01')->minor);
        self::assertNull($journal->balance($owner, $a->id, '2025-01-31'));
        self::assertNull($journal->balance($owner, $a->id, null, new DateTimeImmutable('2000-01-01T00:00:00Z')));
        self::assertSame(2, DB::table('ledger_entries')->where('posting_id', $transfer->postingId)->count());
        $journal->post($owner, $this->command('set', LedgerOperation::Set, $a, 125, '2025-02-03', null, 276));
        self::assertSame(125, $journal->balance($owner, $a->id)->minor);
        self::assertSame('77.31', $a->fresh()->balance);
    }

    public function test_idempotent_replay_and_changed_payload_conflict(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $command = $this->command('open', LedgerOperation::Opening, $asset, 31);
        $first = $journal->post($owner, $command);
        $again = $journal->post($owner, $command);
        self::assertFalse($first->replayed);
        self::assertTrue($again->replayed);
        self::assertSame($first->postingId, $again->postingId);
        try {
            $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 32));
            self::fail('Expected replay conflict.');
        } catch (ValidationException) {
            self::assertSame(1, DB::table('ledger_postings')->count());
        }
    }

    public function test_foreign_account_and_cross_currency_transfer_are_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($other);
        $c = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 71));
        $journal->post($other, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        $journal->post($owner, $this->command('open-c', LedgerOperation::Opening, $c, 0, currency: 'JPY', scale: 0));
        foreach ([$b, $c] as $counter) {
            try {
                $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 12, counter: $counter));
                self::fail('Expected rejected transfer.');
            } catch (ValidationException) {
                self::assertSame(71, $journal->balance($owner, $a->id)->minor);
            }
        }
        self::assertSame(3, DB::table('ledger_postings')->count());
    }

    public function test_overflow_rolls_back_both_legs_and_stale_set_fails(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 10));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, PHP_INT_MAX));
        try {
            $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 1, counter: $b));
            self::fail('Expected overflow.');
        } catch (OverflowException) {
            self::assertSame(10, $journal->balance($owner, $a->id)->minor);
            self::assertSame(PHP_INT_MAX, $journal->balance($owner, $b->id)->minor);
            self::assertSame(2, DB::table('ledger_postings')->count());
        }
        $this->expectException(ValidationException::class);
        $journal->post($owner, $this->command('set', LedgerOperation::Set, $a, 2, expected: 9));
    }

    public function test_outer_transaction_rollback_removes_opening_and_account(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        try {
            DB::transaction(function () use ($owner, $asset, $journal): void {
                $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 31));
                throw new \RuntimeException('Synthetic rollback.');
            });
        } catch (\RuntimeException $error) {
            self::assertSame('Synthetic rollback.', $error->getMessage());
        }
        self::assertNull($journal->balance($owner, $asset->id));
        self::assertSame(0, DB::table('ledger_accounts')->count());
        self::assertSame(0, DB::table('ledger_postings')->count());
    }

    public function test_database_rejects_mutation_and_unbalanced_transfer(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $first = $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 31));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        $transfer = $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 9, counter: $b));
        foreach ([
            fn () => DB::table('ledger_postings')->where('id', $first->postingId)->update(['delta_minor' => 33]),
            fn () => DB::table('ledger_postings')->where('id', $first->postingId)->delete(),
            function () use ($transfer): void {
                $row = (array) DB::table('ledger_postings')->where('id', $transfer->postingId)->first();
                $row['id'] = (string) \Illuminate\Support\Str::uuid();
                $row['operation_key'] = 'unbalanced';
                $row['counter_delta_minor'] = 8;
                DB::table('ledger_postings')->insert($row);
            },
        ] as $attempt) {
            try {
                DB::transaction($attempt);
                self::fail('Expected database constraint rejection.');
            } catch (QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        self::assertSame(22, $journal->balance($owner, $a->id)->minor);
        self::assertSame(9, $journal->balance($owner, $b->id)->minor);
    }

    public function test_backdated_and_unopened_postings_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        try {
            $journal->post($owner, $this->command('unopened', LedgerOperation::Deposit, $asset, 8));
            self::fail('Expected explicit opening requirement.');
        } catch (ValidationException) {
            self::assertNull($journal->balance($owner, $asset->id));
        }
        $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 31));
        $this->expectException(ValidationException::class);
        $journal->post($owner, $this->command('backdated', LedgerOperation::Deposit, $asset, 8, '2025-01-31'));
    }

    public function test_reversal_preserves_original_and_restores_both_legs(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 83));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, 11));
        $transfer = $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 29, '2025-02-02', $b));
        $receipt = $journal->reverse($owner, $transfer->postingId, 'reverse', '2025-02-03', 'Synthetic correction');
        self::assertSame(83, $journal->balance($owner, $a->id)->minor);
        self::assertSame(11, $journal->balance($owner, $b->id)->minor);
        self::assertSame(54, $journal->balance($owner, $a->id, '2025-02-02')->minor);
        self::assertSame(40, $journal->balance($owner, $b->id, '2025-02-02')->minor);
        $this->assertDatabaseHas('ledger_postings', ['id' => $transfer->postingId, 'delta_minor' => -29]);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'reversal_of' => $transfer->postingId, 'effective_on' => '2025-02-02', 'booked_on' => '2025-02-03']);
        self::assertSame('Synthetic correction', \Illuminate\Support\Facades\Crypt::decryptString(DB::table('ledger_postings')->where('id', $receipt->postingId)->value('encrypted_reason')));
        $replay = $journal->reverse($owner, $transfer->postingId, 'reverse', '2025-02-03', 'Synthetic correction');
        self::assertTrue($replay->replayed);
        self::assertSame($receipt->postingId, $replay->postingId);
        foreach ([
            ['reverse', 'Different reason'],
            ['different-key', 'Synthetic correction'],
        ] as [$key, $reason]) {
            try {
                $journal->reverse($owner, $transfer->postingId, $key, '2025-02-03', $reason);
                self::fail('Expected reversal conflict.');
            } catch (ValidationException) {
                self::assertSame(4, DB::table('ledger_postings')->count());
            }
        }
    }

    public function test_opening_and_foreign_posting_cannot_be_reversed(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $a = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $opening = $journal->post($owner, $this->command('open', LedgerOperation::Opening, $a, 23));
        try {
            $journal->reverse($owner, $opening->postingId, 'reverse', '2025-02-02', 'Synthetic correction');
            self::fail('Expected opening guard.');
        } catch (ValidationException) {
            self::assertSame(23, $journal->balance($owner, $a->id)->minor);
        }
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $journal->reverse($other, $opening->postingId, 'reverse', '2025-02-02', 'Synthetic correction');
    }

    public function test_database_rejects_forged_inverse(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open', LedgerOperation::Opening, $a, 11));
        $deposit = $journal->post($owner, $this->command('deposit', LedgerOperation::Deposit, $a, 19));
        $row = (array) DB::table('ledger_postings')->where('id', $deposit->postingId)->first();
        $row['id'] = (string) \Illuminate\Support\Str::uuid();
        $row['operation_key'] = 'forged';
        $row['kind'] = 'reversal';
        $row['reversal_of'] = $deposit->postingId;
        $row['encrypted_reason'] = 'synthetic ciphertext';
        $row['delta_minor'] = -18;
        try {
            DB::transaction(fn () => DB::table('ledger_postings')->insert($row));
            self::fail('Expected database reversal guard.');
        } catch (QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
        self::assertSame(30, $journal->balance($owner, $a->id)->minor);
    }
}
