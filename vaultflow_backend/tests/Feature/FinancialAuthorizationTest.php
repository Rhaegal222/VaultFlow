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
}
