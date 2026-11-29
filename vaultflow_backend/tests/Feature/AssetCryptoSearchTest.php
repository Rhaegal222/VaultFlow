<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AssetCryptoSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_matching_coins_for_an_authenticated_user(): void
    {
        Http::fake([
            'api.coingecko.com/api/v3/search*' => Http::response([
                'coins' => [
                    ['id' => 'solana', 'symbol' => 'sol', 'name' => 'Solana'],
                ],
            ]),
        ]);

        Sanctum::actingAs(User::factory()->create(), ['*']);

        $response = $this->getJson('/api/v1/assets/crypto/search?q=sol');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    ['id' => 'solana', 'symbol' => 'SOL', 'name' => 'Solana'],
                ],
            ]);
    }

    public function test_it_requires_authentication(): void
    {
        $response = $this->getJson('/api/v1/assets/crypto/search?q=sol');

        $response->assertStatus(401);
    }
}
