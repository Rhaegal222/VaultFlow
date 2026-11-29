<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('financial_document_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->string('automatic_type', 40);
            $table->string('selected_type', 40);
            $table->timestamp('created_at');
            $table->unique(['financial_document_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_classifications');
    }
};
