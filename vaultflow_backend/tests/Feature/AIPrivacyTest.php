<?php

namespace Tests\Feature;

use App\Contracts\AIProviderInterface;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AIPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_financial_ai_requires_explicit_processing_authorization(): void
    {
        $provider = \Mockery::mock(AIProviderInterface::class);
        $provider->shouldNotReceive('chat');
        $this->app->instance(AIProviderInterface::class, $provider);
        Sanctum::actingAs(User::factory()->create(), ['*']);

        foreach ([null, false] as $permission) {
            $data = ['text' => 'Synthetic financial document text'];
            if ($permission !== null) {
                $data['authorize_ai_processing'] = $permission;
            }
            $this->postJson('/api/v1/payslips', $data)->assertUnprocessable();
            $this->postJson('/api/v1/smart-capture', $data)->assertUnprocessable();
        }
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
