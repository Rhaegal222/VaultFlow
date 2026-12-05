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
        Schema::create('statement_processing_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('financial_document_id');
            $table->uuid('asset_id');
            $table->integer('document_revision');
            $table->uuid('operation_id');
            $table->string('workflow_version', 16);
            $table->string('status', 16);
            $table->smallInteger('attempts')->default(0);
            $table->uuid('attempt_token')->nullable();
            $table->timestampTz('lease_until')->nullable();
            $table->timestampTz('created_at');
            $table->timestampTz('finished_at')->nullable();
            $table->text('encrypted_result')->nullable();
            $table->string('outcome_code', 32)->nullable();
            $table->foreign(['user_id', 'financial_document_id'], 'p2_run_owned_doc')->references(['user_id', 'id'])->on('financial_documents');
            $table->foreign(['user_id', 'asset_id'], 'p2_run_owned_asset')->references(['user_id', 'id'])->on('assets');
            $table->unique(['user_id', 'operation_id'], 'p2_run_operation');
            $table->index(['status', 'lease_until']);
        });
        DB::statement("ALTER TABLE statement_processing_runs ADD CONSTRAINT p2_run_state CHECK (document_revision > 0 AND attempts BETWEEN 0 AND 3 AND status IN ('queued','running','succeeded','blocked','failed') AND ((status = 'running' AND attempt_token IS NOT NULL AND lease_until IS NOT NULL) OR (status <> 'running' AND attempt_token IS NULL AND lease_until IS NULL)) AND ((status = 'succeeded') = (encrypted_result IS NOT NULL)))");
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_processing_runs');
    }
};
