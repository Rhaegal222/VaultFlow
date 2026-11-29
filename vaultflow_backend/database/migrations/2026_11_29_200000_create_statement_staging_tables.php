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
        Schema::table('assets', fn (Blueprint $table) => $table->unique(['user_id', 'id'], 'p2_asset_owner_identity'));
        Schema::table('financial_documents', fn (Blueprint $table) => $table->unique(['user_id', 'id'], 'p2_document_owner_identity'));
        Schema::table('document_extractions', fn (Blueprint $table) => $table->unique(['financial_document_id', 'id'], 'p2_extraction_document_identity'));

        Schema::create('statement_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('asset_id');
            $table->uuid('financial_document_id');
            $table->uuid('document_extraction_id')->unique();
            $table->string('payload_digest', 64);
            $table->string('currency', 3);
            $table->smallInteger('currency_scale');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 32);
            $table->integer('row_count');
            $table->timestampTz('known_at');
            $table->foreign(['user_id', 'asset_id'], 'p2_import_owned_asset')->references(['user_id', 'id'])->on('assets');
            $table->foreign(['user_id', 'financial_document_id'], 'p2_import_owned_document')->references(['user_id', 'id'])->on('financial_documents');
            $table->foreign(['financial_document_id', 'document_extraction_id'], 'p2_import_document_extraction')->references(['financial_document_id', 'id'])->on('document_extractions');
            $table->index(['user_id', 'asset_id', 'period_start', 'period_end'], 'p2_import_account_period');
        });
        DB::statement("ALTER TABLE statement_imports ADD CONSTRAINT p2_import_bounds CHECK (period_start <= period_end AND row_count BETWEEN 0 AND 10000 AND currency = 'EUR' AND currency_scale = 2 AND status IN ('staged', 'requires_review'))");

        Schema::create('statement_import_rows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('statement_import_id')->constrained('statement_imports')->cascadeOnDelete();
            $table->integer('source_page');
            $table->integer('source_row');
            $table->date('booking_date');
            $table->date('value_date')->nullable();
            $table->bigInteger('amount_minor');
            $table->text('encrypted_evidence');
            $table->unique(['statement_import_id', 'source_page', 'source_row'], 'p2_import_source_row');
            $table->index(['statement_import_id', 'booking_date']);
        });
        DB::statement('ALTER TABLE statement_import_rows ADD CONSTRAINT p2_import_row_bounds CHECK (source_page > 0 AND source_row > 0 AND amount_minor BETWEEN -999999999999 AND 999999999999 AND amount_minor <> 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_import_rows');
        Schema::dropIfExists('statement_imports');
        Schema::table('document_extractions', fn (Blueprint $table) => $table->dropUnique('p2_extraction_document_identity'));
        Schema::table('financial_documents', fn (Blueprint $table) => $table->dropUnique('p2_document_owner_identity'));
        Schema::table('assets', fn (Blueprint $table) => $table->dropUnique('p2_asset_owner_identity'));
    }
};
