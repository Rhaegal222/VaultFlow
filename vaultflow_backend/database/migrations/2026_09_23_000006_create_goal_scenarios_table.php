<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('goal_scenarios', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('financial_goal_id')->constrained('financial_goals')->cascadeOnDelete();
            $table->string('name');
            $table->decimal('monthly_income', 15, 2)->default(0);
            $table->decimal('monthly_fixed_expenses', 15, 2)->default(0);
            // Array of {month_offset: int, amount: float, label: string} applied on top of the
            // monthly accrual, e.g. a car down payment at month_offset 0.
            $table->json('one_time_costs')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goal_scenarios');
    }
};
