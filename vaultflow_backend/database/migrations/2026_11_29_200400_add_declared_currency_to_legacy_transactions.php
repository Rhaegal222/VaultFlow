<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->string('currency', 3)->nullable());
        DB::statement("ALTER TABLE transactions ADD CONSTRAINT p2_legacy_declared_currency CHECK (currency IS NULL OR currency ~ '^[A-Z]{3}$')");
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn('currency'));
    }
};
