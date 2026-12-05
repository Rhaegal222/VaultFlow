<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statement_overlap_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('statement_import_id')->unique()->constrained('statement_imports')->cascadeOnDelete();
            $table->string('payload_digest', 64);
            $table->text('encrypted_decisions');
            $table->timestampTz('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statement_overlap_reviews');
    }
};
