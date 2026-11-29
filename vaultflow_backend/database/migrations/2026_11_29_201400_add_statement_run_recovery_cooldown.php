<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('statement_processing_runs', function (Blueprint $table) {
            $table->timestampTz('recovery_not_before')->nullable();
            $table->index(['status', 'recovery_not_before', 'created_at'], 'p2_run_recovery_scan');
        });
    }

    public function down(): void
    {
        Schema::table('statement_processing_runs', function (Blueprint $table) {
            $table->dropIndex('p2_run_recovery_scan');
            $table->dropColumn('recovery_not_before');
        });
    }
};
