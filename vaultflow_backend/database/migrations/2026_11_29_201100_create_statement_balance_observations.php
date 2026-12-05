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
        Schema::table('statement_imports', fn (Blueprint $table) => $table->unique(['id', 'document_extraction_id'], 'p2_balance_import_extraction'));
        Schema::table('document_reviews', fn (Blueprint $table) => $table->unique(['id', 'document_extraction_id'], 'p2_balance_review_extraction'));
        Schema::create('statement_balance_observations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('statement_import_id')->unique();
            $table->uuid('document_extraction_id');
            $table->uuid('document_review_id');
            $table->bigInteger('closing_minor');
            $table->timestampTz('known_at', 6);
            $table->foreign(['statement_import_id', 'document_extraction_id'], 'p2_balance_import_lineage')
                ->references(['id', 'document_extraction_id'])->on('statement_imports')->cascadeOnDelete();
            $table->foreign(['document_review_id', 'document_extraction_id'], 'p2_balance_review_lineage')
                ->references(['id', 'document_extraction_id'])->on('document_reviews');
        });
        DB::statement('ALTER TABLE statement_balance_observations ADD CONSTRAINT p2_balance_minor_bounds CHECK (closing_minor BETWEEN -999999999999 AND 999999999999)');
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_balance_observations');
        Schema::table('document_reviews', fn (Blueprint $table) => $table->dropUnique('p2_balance_review_extraction'));
        Schema::table('statement_imports', fn (Blueprint $table) => $table->dropUnique('p2_balance_import_extraction'));
    }
};
