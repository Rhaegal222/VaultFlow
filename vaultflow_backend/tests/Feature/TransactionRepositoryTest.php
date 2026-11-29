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
}
