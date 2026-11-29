<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_limited_tokens_cannot_read_financial_resources(): void
    {
        $user = User::factory()->create();
        foreach (['issue:2fa', 'issue-access-token'] as $ability) {
            $token = $user->createToken('synthetic', [$ability])->plainTextToken;
            $this->withToken($token)->getJson('/api/v1/assets')->assertForbidden();
        }
    }

    public function test_foreign_asset_cannot_be_read_or_used_in_transaction(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'CASH', 'balance' => 0, 'tracking_enabled' => true]);
        $this->withToken($other->createToken('synthetic', ['*'])->plainTextToken);
        $this->getJson('/api/v1/assets/'.$asset->id)->assertForbidden();
        $row = ['date' => '2025-03-01', 'amount' => 19, 'type' => 'EXPENSE', 'description' => 'Synthetic', 'from_asset_id' => $asset->id];
        $this->postJson('/api/v1/transactions', $row)->assertUnprocessable();
        $this->postJson('/api/v1/transactions/import', ['transactions' => [$row]])->assertUnprocessable();
    }
    public function test_refresh_token_cannot_request_or_verify_otp(): void
    {
        $user = User::factory()->create(['two_factor_enabled' => true]);
        $this->withToken($user->createToken('synthetic', ['issue-access-token'])->plainTextToken);
        $this->postJson('/api/v1/auth/2fa/resend')->assertUnauthorized();
        $this->postJson('/api/v1/auth/2fa/verify', ['code' => '123456'])->assertUnauthorized();
    }

    public function test_otp_resend_does_not_disclose_code(): void
    {
        $user = User::factory()->create(['two_factor_enabled' => true]);
        $this->withToken($user->createToken('synthetic', ['issue:2fa'])->plainTextToken);
        $this->postJson('/api/v1/auth/2fa/resend')->assertOk()->assertJsonMissingPath('data.code');
    }
    public function test_foreign_goals_and_transactions_are_not_accessible(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $goal = \App\Models\FinancialGoal::create([
            'user_id' => $owner->id, 'name' => 'Synthetic goal',
            'target_amount' => 80, 'starting_balance' => 0,
        ]);
        $tx = \App\Models\Transaction::create([
            'user_id' => $owner->id, 'date' => '2025-03-01',
            'amount' => 12, 'type' => 'INCOME', 'description' => 'Synthetic',
        ]);
        $this->withToken($other->createToken('synthetic', ['*'])->plainTextToken);
        $this->getJson('/api/v1/goals/'.$goal->id)->assertForbidden();
        $this->getJson('/api/v1/goals/'.$goal->id.'/projection')->assertForbidden();
        $this->deleteJson('/api/v1/goals/'.$goal->id)->assertForbidden();
        $this->getJson('/api/v1/transactions/'.$tx->id)->assertForbidden();
        $this->deleteJson('/api/v1/transactions/'.$tx->id)->assertForbidden();
        $this->assertDatabaseHas('financial_goals', ['id' => $goal->id]);
        $this->assertDatabaseHas('transactions', ['id' => $tx->id]);
    }

    public function test_limited_tokens_cannot_export_or_process_documents(): void
    {
        $user = User::factory()->create();
        $this->withToken($user->createToken('synthetic', ['issue-access-token'])->plainTextToken);
        $this->getJson('/api/v1/exports/dossier')->assertForbidden();
        $this->getJson('/api/v1/payslips')->assertForbidden();
        $this->postJson('/api/v1/smart-capture', ['text' => 'Synthetic transaction'])->assertForbidden();
    }
}
