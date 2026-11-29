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
        Schema::table('statement_overlap_reviews', function (Blueprint $table) {
            $table->timestampTz('lineage_recorded_at')->nullable();
            $table->unique(['id', 'statement_import_id'], 'p2_review_batch_identity');
        });
        Schema::table('statement_import_rows', fn (Blueprint $table) => $table->unique(['id', 'statement_import_id'], 'p2_row_batch_identity'));
        Schema::create('statement_overlap_lineage', function (Blueprint $table) {
            $table->uuid('source_row_id')->primary();
            $table->uuid('review_id');
            $table->uuid('statement_import_id');
            $table->foreignUuid('target_row_id')->nullable()->constrained('statement_import_rows');
            $table->foreign(['review_id', 'statement_import_id'], 'p2_lineage_review_batch')->references(['id', 'statement_import_id'])->on('statement_overlap_reviews')->cascadeOnDelete();
            $table->foreign(['source_row_id', 'statement_import_id'], 'p2_lineage_source_batch')->references(['id', 'statement_import_id'])->on('statement_import_rows')->cascadeOnDelete();
            $table->unique(['review_id', 'target_row_id'], 'p2_lineage_unique_target');
            $table->index('target_row_id');
        });
        DB::statement('ALTER TABLE statement_overlap_lineage ADD CONSTRAINT p2_lineage_distinct CHECK (source_row_id <> target_row_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_overlap_lineage');
        Schema::table('statement_import_rows', fn (Blueprint $table) => $table->dropUnique('p2_row_batch_identity'));
        Schema::table('statement_overlap_reviews', function (Blueprint $table) {
            $table->dropUnique('p2_review_batch_identity');
            $table->dropColumn('lineage_recorded_at');
        });
    }
};
