<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\TransactionTransferMatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTransferMatchingServiceTest extends TestCase
{
    use RefreshDatabase;

    private function makeAsset(User $user, string $name): Asset
    {
        return Asset::create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => 'LIQUIDITY',
        ]);
    }

    public function test_it_matches_an_outflow_and_inflow_of_the_same_amount_across_accounts()
    {
        $user = User::factory()->create();
        $checking = $this->makeAsset($user, 'Checking');
        $broker = $this->makeAsset($user, 'Broker');

        $outflow = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-10',
            'amount' => 500,
            'currency' => 'EUR',
            'type' => 'EXPENSE',
            'description' => 'Bonifico verso Broker',
            'from_asset_id' => $checking->id,
        ]);

        $inflow = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-12', // within the +/-3 day window
            'amount' => 500,
            'currency' => 'EUR',
            'type' => 'INCOME',
            'description' => 'Accredito da Checking',
            'to_asset_id' => $broker->id,
        ]);

        $flagged = (new TransactionTransferMatchingService())->matchForUser($user);

        $this->assertSame(2, $flagged);

        $outflow->refresh();
        $inflow->refresh();

        $this->assertTrue($outflow->is_internal_transfer);
        $this->assertTrue($inflow->is_internal_transfer);
        $this->assertSame($inflow->id, $outflow->matched_transfer_id);
        $this->assertSame($outflow->id, $inflow->matched_transfer_id);
    }

    public function test_it_does_not_match_transactions_outside_the_date_window_or_with_different_amounts()
    {
        $user = User::factory()->create();
        $checking = $this->makeAsset($user, 'Checking');
        $broker = $this->makeAsset($user, 'Broker');

        // Same amount, but 5 days apart (outside the default 3-day window).
        $outflowTooFar = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-01',
            'amount' => 200,
            'currency' => 'EUR',
            'type' => 'EXPENSE',
            'description' => 'Bonifico',
            'from_asset_id' => $checking->id,
        ]);

        $inflowTooFar = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-01-06',
            'amount' => 200,
            'currency' => 'EUR',
            'type' => 'INCOME',
            'description' => 'Accredito',
            'to_asset_id' => $broker->id,
        ]);

        // Different amount, same day.
        $outflowDifferentAmount = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-02-01',
            'amount' => 100,
            'currency' => 'EUR',
            'type' => 'EXPENSE',
            'description' => 'Spesa reale',
            'from_asset_id' => $checking->id,
        ]);

        $inflowDifferentAmount = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-02-01',
            'amount' => 150,
            'currency' => 'EUR',
            'type' => 'INCOME',
            'description' => 'Entrata reale',
            'to_asset_id' => $broker->id,
        ]);

        $flagged = (new TransactionTransferMatchingService())->matchForUser($user);

        $this->assertSame(0, $flagged);

        foreach ([$outflowTooFar, $inflowTooFar, $outflowDifferentAmount, $inflowDifferentAmount] as $tx) {
            $tx->refresh();
            $this->assertFalse($tx->is_internal_transfer);
            $this->assertNull($tx->matched_transfer_id);
        }
    }

    public function test_it_leaves_all_competing_candidates_for_review()
    {
        $user = User::factory()->create();
        $checking = $this->makeAsset($user, 'Checking');
        $broker = $this->makeAsset($user, 'Broker');

        $outflow = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-03-10',
            'amount' => 300,
            'currency' => 'EUR',
            'type' => 'EXPENSE',
            'description' => 'Bonifico',
            'from_asset_id' => $checking->id,
        ]);

        // Farther candidate (2 days away).
        $farInflow = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-03-12',
            'amount' => 300,
            'currency' => 'EUR',
            'type' => 'INCOME',
            'description' => 'Accredito lontano',
            'to_asset_id' => $broker->id,
        ]);

        // Closer candidate (same day) does not resolve ambiguity.
        $closeInflow = Transaction::create([
            'user_id' => $user->id,
            'date' => '2026-03-10',
            'amount' => 300,
            'currency' => 'EUR',
            'type' => 'INCOME',
            'description' => 'Accredito vicino',
            'to_asset_id' => $broker->id,
        ]);

        (new TransactionTransferMatchingService())->matchForUser($user);

        $outflow->refresh();
        $closeInflow->refresh();
        $farInflow->refresh();

        $this->assertNull($outflow->matched_transfer_id);
        $this->assertFalse($outflow->is_internal_transfer);
        $this->assertFalse($closeInflow->is_internal_transfer);
        $this->assertFalse($farInflow->is_internal_transfer);
    }

    public function test_unknown_currency_or_one_minor_residual_cannot_auto_match(): void
    {
        $owner = User::factory()->create();
        $a = $this->makeAsset($owner, 'Synthetic A');
        $b = $this->makeAsset($owner, 'Synthetic B');
        $out = Transaction::create(['user_id' => $owner->id, 'date' => '2044-04-04', 'amount' => '19.00',
            'type' => 'EXPENSE', 'description' => 'Synthetic debit', 'from_asset_id' => $a->id, 'currency' => 'EUR']);
        $in = Transaction::create(['user_id' => $owner->id, 'date' => '2044-04-04', 'amount' => '19.00',
            'type' => 'INCOME', 'description' => 'Synthetic credit', 'to_asset_id' => $b->id]);
        $service = new TransactionTransferMatchingService();
        $this->assertSame(0, $service->matchForUser($owner));
        $in->update(['currency' => 'EUR', 'amount' => '19.01']);
        $this->assertSame(0, $service->matchForUser($owner));
        $this->assertNull($out->refresh()->matched_transfer_id);
        $in->update(['amount' => '19.00']);
        $this->assertSame(2, $service->matchForUser($owner));
        $this->assertSame(0, $service->matchForUser($owner));
    }

    public function test_partial_collection_cannot_hide_a_competing_candidate(): void
    {
        $owner = User::factory()->create();
        $a = $this->makeAsset($owner, 'Synthetic A');
        $b = $this->makeAsset($owner, 'Synthetic B');
        $out = Transaction::create(['user_id' => $owner->id, 'date' => '2044-04-04', 'amount' => '11.00',
            'type' => 'EXPENSE', 'description' => 'Synthetic debit', 'from_asset_id' => $a->id, 'currency' => 'EUR']);
        $in = Transaction::create(['user_id' => $owner->id, 'date' => '2044-04-04', 'amount' => '11.00',
            'type' => 'INCOME', 'description' => 'Synthetic credit', 'to_asset_id' => $b->id, 'currency' => 'EUR']);
        Transaction::create(['user_id' => $owner->id, 'date' => '2044-04-05', 'amount' => '11.00',
            'type' => 'INCOME', 'description' => 'Synthetic competing credit', 'to_asset_id' => $b->id, 'currency' => 'EUR']);
        $this->assertSame(0, (new TransactionTransferMatchingService())->match(collect([$out, $in])));
        $this->assertNull($out->refresh()->matched_transfer_id);
    }

}
