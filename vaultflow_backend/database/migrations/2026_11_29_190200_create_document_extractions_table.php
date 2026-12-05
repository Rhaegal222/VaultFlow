<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_documents', function (Blueprint $table) {
            $table->unsignedInteger('revision')->default(0);
        });
        Schema::create('document_extractions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('financial_document_id')->constrained('financial_documents')->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->string('parser_id', 100);
            $table->string('parser_version', 32);
            $table->text('payload');
            $table->timestamp('created_at');
            $table->unique(['financial_document_id', 'revision']);
        });
        Schema::create('document_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('document_extraction_id')->constrained('document_extractions')->cascadeOnDelete();
            $table->string('decision', 32);
            $table->text('corrections')->nullable();
            $table->timestamp('created_at');
            $table->unique('document_extraction_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_reviews');
        Schema::dropIfExists('document_extractions');
        Schema::table('financial_documents', fn (Blueprint $table) => $table->dropColumn('revision'));
    }
};
