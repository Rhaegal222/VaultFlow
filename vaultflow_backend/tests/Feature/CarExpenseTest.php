<?php

namespace Tests\Feature;

use App\Models\CarExpense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CarExpenseTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_stores_car_expense_via_api_v1()
    {
        Sanctum::actingAs(User::factory()->create());

        $payload = [
            'type' => 'fixed',
            'amount' => 100.50,
            'description' => 'Bollo',
            'date' => '2025-01-15',
        ];

        $response = $this->postJson('/api/v1/expenses/car-expenses', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'amount' => 100.50,
                    'description' => 'Bollo',
                ]
            ]);

        $this->assertDatabaseHas('car_expenses', [
            'amount' => 100.50,
            'description' => 'Bollo',
        ]);
    }

    public function test_it_prevents_budget_overflow()
    {
        Sanctum::actingAs(User::factory()->create());
        Config::set('app.locale', 'it');
        
        // Seed initial expense to limit
        CarExpense::create([
            'type' => 'fixed',
            'amount' => 950.00,
            'description' => 'Initial',
            'date' => '2025-01-10',
        ]);

        $payload = [
            'type' => 'unexpected',
            'amount' => 60.00, // 950 + 60 = 1010 > 1000
            'description' => 'Overflow',
            'date' => '2025-01-15',
        ];

        $response = $this->postJson('/api/v1/expenses/car-expenses', $payload);

        $response->assertStatus(400) // ErrorResponse defaults to 400 or exception code
            ->assertJson([
                'success' => false,
                'message' => 'Budget superato: il limite annuale è di 1000 €.',
            ]);
    }
}
