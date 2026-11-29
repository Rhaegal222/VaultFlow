<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_state_events', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('financial_document_id')->constrained('financial_documents')->cascadeOnDelete();
            $table->string('from_status', 32);
            $table->string('to_status', 32);
            $table->timestamp('created_at');
            $table->index(['financial_document_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_state_events');
    }
};
