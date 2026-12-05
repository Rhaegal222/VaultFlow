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
        Schema::create('statement_revision_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('current_import_id')->unique()->constrained('statement_imports')->cascadeOnDelete();
            $table->foreignUuid('previous_import_id')->constrained('statement_imports')->cascadeOnDelete();
            $table->string('payload_digest', 64);
            $table->text('encrypted_evidence');
            $table->timestampTz('created_at');
        });
        DB::statement('ALTER TABLE statement_revision_reviews ADD CONSTRAINT p2_revision_distinct_imports CHECK (current_import_id <> previous_import_id)');
    }

    public function down(): void
    {
        if (DB::table('statement_revision_reviews')->exists()) {
            throw new \RuntimeException('Statement revision evidence requires review before rollback.');
        }
        Schema::dropIfExists('statement_revision_reviews');
    }
};
