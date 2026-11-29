<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Transaction\TransactionInterface;
use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Covers TransactionRepository directly, and confirms the container
 * resolves it through its new STD-008 contract (TransactionInterface),
 * added alongside this test.
 */
class TransactionRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private function makeAsset(User $user): Asset
    {
        return Asset::create([
            'user_id' => $user->id,
            'name' => 'Checking',
            'type' => 'LIQUIDITY',
        ]);
    }

    public function test_the_container_resolves_transaction_interface_to_transaction_repository(): void
    {
        $this->assertInstanceOf(
            TransactionRepository::class,
            app(TransactionInterface::class)
        );
    }

    public function test_get_paginated_filters_by_type_and_excludes_transfers(): void
    {
        $user = User::factory()->create();
        $asset = $this->makeAsset($user);
        $repository = new TransactionRepository();

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-01',
            'amount' => 100,
            'type' => 'INCOME',
            'description' => 'Stipendio',
            'to_asset_id' => $asset->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-02',
            'amount' => 50,
            'type' => 'EXPENSE',
            'description' => 'Spesa',
            'from_asset_id' => $asset->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-03',
            'amount' => 200,
            'type' => 'INCOME',
            'description' => 'Giroconto interno',
            'to_asset_id' => $asset->id,
            'is_internal_transfer' => true,
        ]);

        $incomeOnly = $repository->getPaginated($user, type: 'INCOME');
        $this->assertSame(2, $incomeOnly->total());

        $incomeExcludingTransfers = $repository->getPaginated($user, type: 'INCOME', excludeTransfers: true);
        $this->assertSame(1, $incomeExcludingTransfers->total());
        $this->assertSame('Stipendio', $incomeExcludingTransfers->first()->description);
    }

    public function test_get_since_filters_by_date_and_optional_types(): void
    {
        $user = User::factory()->create();
        $asset = $this->makeAsset($user);
        $repository = new TransactionRepository();

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2025-01-01',
            'amount' => 100,
            'type' => 'INCOME',
            'description' => 'Vecchia',
            'to_asset_id' => $asset->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-06-01',
            'amount' => 300,
            'type' => 'INCOME',
            'description' => 'Recente entrata',
            'to_asset_id' => $asset->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-06-02',
            'amount' => 30,
            'type' => 'EXPENSE',
            'description' => 'Recente uscita',
            'from_asset_id' => $asset->id,
        ]);

        $since = Carbon::parse('2026-01-01');

        $all = $repository->getSince($user, $since);
        $this->assertSame(2, $all->count());

        $incomeOnly = $repository->getSince($user, $since, ['INCOME']);
        $this->assertSame(1, $incomeOnly->count());
        $this->assertSame('Recente entrata', $incomeOnly->first()->description);
    }

    public function test_find_unmatched_transfer_candidates_excludes_transfers_and_matched_rows(): void
    {
        $user = User::factory()->create();
        $asset = $this->makeAsset($user);
        $repository = new TransactionRepository();

        $unmatched = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-01',
            'amount' => 100,
            'type' => 'EXPENSE',
            'description' => 'Candidata',
            'from_asset_id' => $asset->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-02',
            'amount' => 50,
            'type' => 'EXPENSE',
            'description' => 'Gia matchata',
            'from_asset_id' => $asset->id,
            'matched_transfer_id' => $unmatched->id,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-03',
            'amount' => 20,
            'type' => 'TRANSFER',
            'description' => 'Trasferimento manuale',
            'from_asset_id' => $asset->id,
            'is_internal_transfer' => true,
        ]);

        $candidates = $repository->findUnmatchedTransferCandidates($user);

        $this->assertCount(1, $candidates);
        $this->assertSame($unmatched->id, $candidates->first()->id);
    }

    public function test_create_update_and_delete(): void
    {
        $user = User::factory()->create();
        $asset = $this->makeAsset($user);
        $repository = new TransactionRepository();

        $transaction = $repository->create([
            'user_id' => $user->id,
            'date' => '2026-01-01',
            'amount' => 42,
            'type' => 'INCOME',
            'description' => 'Originale',
            'to_asset_id' => $asset->id,
        ]);

        $updated = $repository->update($transaction, ['description' => 'Aggiornata']);
        $this->assertSame('Aggiornata', $updated->description);

        $repository->delete($updated);
        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
    }

    public function test_linked_legacy_rows_cannot_be_mutated_or_deleted_even_from_stale_models(): void
    {
        $owner = User::factory()->create();
        $a = $this->makeAsset($owner);
        $b = $this->makeAsset($owner);
        $out = Transaction::create(['user_id' => $owner->id, 'date' => '2053-01-03',
            'amount' => '27.00', 'currency' => 'EUR', 'type' => 'EXPENSE',
            'description' => 'Synthetic debit', 'from_asset_id' => $a->id]);
        $in = Transaction::create(['user_id' => $owner->id, 'date' => '2053-01-04',
            'amount' => '27.00', 'currency' => 'EUR', 'type' => 'INCOME',
            'description' => 'Synthetic credit', 'to_asset_id' => $b->id]);
        (new \App\Services\Transactions\TransactionTransferMatchingService())->matchForUser($owner);
        $repository = new TransactionRepository();
        foreach ([
            fn () => $repository->update($out, ['amount' => '28.00']),
            fn () => $repository->delete($in),
        ] as $command) {
            try {
                $command();
                $this->fail('Linked transaction was modified.');
            } catch (\Illuminate\Validation\ValidationException) {
                $this->assertDatabaseCount('transactions', 2);
            }
        }
        $this->assertSame($in->id, $out->refresh()->matched_transfer_id);
        $this->assertSame($out->id, $in->refresh()->matched_transfer_id);
        $this->assertSame('27.00', $out->amount);
        // A historical one-sided incoming link must not be silently broken either.
        $target = Transaction::create(['user_id' => $owner->id, 'date' => '2053-02-01',
            'amount' => '9.00', 'type' => 'INCOME', 'description' => 'Synthetic historical target', 'to_asset_id' => $b->id]);
        $source = Transaction::create(['user_id' => $owner->id, 'date' => '2053-02-02',
            'amount' => '9.00', 'type' => 'EXPENSE', 'description' => 'Synthetic historical source',
            'from_asset_id' => $a->id, 'matched_transfer_id' => $target->id]);
        try {
            $repository->delete($target);
            $this->fail('Inbound link was orphaned.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame($target->id, $source->refresh()->matched_transfer_id);
        }
    }

    public function test_atomic_legacy_batch_rolls_back_after_second_insert_failure(): void
    {
        $owner = User::factory()->create();
        $asset = $this->makeAsset($owner);
        $service = app(\App\Services\TransactionService::class);
        $dto = fn (string $description) => new \App\Data\Transactions\TransactionData(
            date: '2053-02-01', value_date: null, amount: 17.0, type: 'INCOME',
            description: $description, category_id: null, from_asset_id: null, to_asset_id: $asset->id,
            currency: 'EUR');
        try {
            $service->importBatch($owner, [$dto('Synthetic valid'), $dto(str_repeat('x', 256))]);
            $this->fail('Invalid batch accepted.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame('22001', $e->errorInfo[0]);
            $this->assertDatabaseCount('transactions', 0);
        }
        $result = $service->importBatch($owner, [$dto('Synthetic valid')]);
        $this->assertCount(1, $result['transactions']);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_repository_rejects_foreign_account_before_any_batch_write(): void
    {
        $owner = User::factory()->create();
        $owned = $this->makeAsset($owner);
        $foreign = $this->makeAsset(User::factory()->create());
        $repository = new TransactionRepository();
        $row = ['user_id' => $owner->id, 'date' => '2053-03-01', 'amount' => '31.00',
            'type' => 'INCOME', 'description' => 'Synthetic credit', 'to_asset_id' => $owned->id];
        try {
            $repository->createMany([$row, array_replace($row, ['to_asset_id' => $foreign->id])]);
            $this->fail('Foreign account was accepted.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseCount('transactions', 0);
        }
    }


    public function test_keyed_legacy_import_replays_and_conflicts_without_recreating_deleted_rows(): void
    {
        $owner = User::factory()->create();
        $asset = $this->makeAsset($owner);
        $service = app(\App\Services\TransactionService::class);
        $key = (string) \Illuminate\Support\Str::uuid();
        $dto = fn (string $description) => new \App\Data\Transactions\TransactionData(
            date: '2054-01-03', value_date: null, amount: 29.0, type: 'INCOME',
            description: $description, category_id: null, from_asset_id: null, to_asset_id: $asset->id, currency: 'EUR');
        $items = [$dto('Synthetic first'), $dto('Synthetic second')];
        $first = $service->importBatch($owner, $items, $key);
        $this->assertFalse($first['replayed']);
        $again = $service->importBatch($owner, $items, $key);
        $this->assertTrue($again['replayed']);
        $this->assertSame($first['transactions']->pluck('id')->all(), $again['transactions']->pluck('id')->all());
        $this->assertSame($first['matched_count'], $again['matched_count']);
        $this->assertDatabaseCount('transactions', 2);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);
        $stored = \Illuminate\Support\Facades\DB::table('legacy_transaction_import_receipts')->first();
        $this->assertStringNotContainsString($first['transactions']->first()->id, $stored->encrypted_receipt);
        try {
            $service->importBatch($owner, array_reverse($items), $key);
            $this->fail('Changed command replay accepted.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseCount('transactions', 2);
        }
        $service->delete($first['transactions']->first());
        try {
            $service->importBatch($owner, $items, $key);
            $this->fail('Deleted row was recreated.');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertDatabaseCount('transactions', 1);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);
        }
        $other = User::factory()->create();
        $otherAsset = $this->makeAsset($other);
        $otherItem = new \App\Data\Transactions\TransactionData(
            date: '2054-01-03', value_date: null, amount: 29.0, type: 'INCOME',
            description: 'Synthetic other', category_id: null, from_asset_id: null, to_asset_id: $otherAsset->id, currency: 'EUR');
        $this->assertFalse($service->importBatch($other, [$otherItem], $key)['replayed']);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', 2);
        $this->assertDatabaseCount('transactions', 2);
    }

}
