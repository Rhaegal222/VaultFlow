<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds an optional crypto_config JSON blob to assets, mirroring how
     * interest_config already carries type-specific settings for
     * interest-bearing assets. For type=CRYPTO assets this stores:
     * {coin_id, symbol, quantity, cost_basis}. Additive and nullable, so
     * existing non-crypto assets are unaffected.
     */
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->json('crypto_config')->nullable()->after('interest_config');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('crypto_config');
        });
    }
};
