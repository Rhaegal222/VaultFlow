<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Per-user configuration for the payslip anomaly detector: the
     * verbally-agreed "target" net salary and the thresholds used to
     * flag deviations. Kept in its own table (rather than on `users`)
     * to stay additive and scoped to the payslip-tracker feature.
     */
    public function up(): void
    {
        Schema::create('payslip_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('target_net_amount', 12, 2)->nullable();
            $table->decimal('deviation_threshold_percent', 5, 2)->default(15.00);
            $table->decimal('shortfall_threshold_percent', 5, 2)->default(5.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payslip_settings');
    }
};
