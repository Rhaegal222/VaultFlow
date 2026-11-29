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
        Schema::create('staged_transfer_reconciliations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('outflow_row_id')->constrained('statement_import_rows');
            $table->foreignUuid('inflow_row_id')->constrained('statement_import_rows');
            $table->string('policy_version', 16);
            $table->unsignedSmallInteger('window_days');
            $table->timestampTz('decided_at');
            $table->unique(['user_id', 'outflow_row_id', 'inflow_row_id'], 'p2_transfer_pair_once');
        });
        DB::statement('ALTER TABLE staged_transfer_reconciliations ADD CONSTRAINT p2_transfer_distinct CHECK (outflow_row_id <> inflow_row_id AND window_days BETWEEN 0 AND 366)');
        Schema::create('staged_transfer_active_legs', function (Blueprint $table) {
            $table->foreignUuid('statement_import_row_id')->primary()->constrained('statement_import_rows');
            $table->foreignUuid('reconciliation_id')->constrained('staged_transfer_reconciliations')->cascadeOnDelete();
            $table->index('reconciliation_id');
        });
        Schema::create('staged_transfer_reversals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('reconciliation_id')->unique()->constrained('staged_transfer_reconciliations')->cascadeOnDelete();
            $table->string('reason_digest', 64);
            $table->text('encrypted_reason');
            $table->timestampTz('reversed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staged_transfer_reversals');
        Schema::dropIfExists('staged_transfer_active_legs');
        Schema::dropIfExists('staged_transfer_reconciliations');
    }
};
