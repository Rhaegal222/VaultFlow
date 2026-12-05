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
        Schema::create('salary_receipt_decisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('obligation_id');
            $table->foreignUuid('obligation_revision_id')->constrained('salary_obligation_revisions');
            $table->foreignUuid('payroll_link_id')->constrained('salary_payroll_links');
            $table->uuid('operation_id');
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->timestampTz('decided_at');
            $table->foreign(['user_id', 'obligation_id'], 'p2_receipt_owned_obligation')->references(['user_id', 'id'])->on('salary_obligations');
            $table->unique(['user_id', 'operation_id'], 'p2_receipt_operation');
        });
        Schema::create('salary_receipt_allocations', function (Blueprint $table) {
            $table->foreignUuid('decision_id')->constrained('salary_receipt_decisions')->cascadeOnDelete();
            $table->foreignUuid('movement_id')->constrained('statement_import_rows');
            $table->bigInteger('amount_minor');
            $table->primary(['decision_id', 'movement_id']);
        });
        DB::statement('ALTER TABLE salary_receipt_allocations ADD CONSTRAINT p2_salary_allocated_positive CHECK (amount_minor BETWEEN 1 AND 999999999999)');
        Schema::create('salary_receipt_active', function (Blueprint $table) {
            $table->uuid('movement_id')->primary();
            $table->uuid('decision_id');
            $table->foreign(['decision_id', 'movement_id'], 'p2_active_receipt_allocation')->references(['decision_id', 'movement_id'])->on('salary_receipt_allocations')->cascadeOnDelete();
            $table->index('decision_id');
        });
        Schema::create('salary_receipt_reversals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('decision_id')->unique()->constrained('salary_receipt_decisions')->cascadeOnDelete();
            $table->string('reason_digest', 64);
            $table->text('encrypted_reason');
            $table->timestampTz('reversed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_receipt_reversals');
        Schema::dropIfExists('salary_receipt_active');
        Schema::dropIfExists('salary_receipt_allocations');
        Schema::dropIfExists('salary_receipt_decisions');
    }
};
