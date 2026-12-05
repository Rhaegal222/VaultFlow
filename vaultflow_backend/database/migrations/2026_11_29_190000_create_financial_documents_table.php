<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('content_hash', 64);
            $table->unsignedBigInteger('size_bytes');
            $table->string('mime_type', 100);
            $table->string('source', 32);
            $table->string('type', 32)->default('unknown');
            $table->string('status', 32)->default('received');
            $table->string('validation_status', 32)->default('unvalidated');
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->string('parser_version')->nullable();
            $table->text('encrypted_content');
            $table->timestamps();
            $table->unique(['user_id', 'content_hash']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_documents');
    }
};
