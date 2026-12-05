<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('financial_documents', function (Blueprint $table) {
            $table->timestamp('processing_started_at')->nullable();
            $table->string('processing_error', 64)->nullable();
            $table->index(['status', 'processing_started_at']);
        });
    }

    public function down(): void
    {
        Schema::table('financial_documents', function (Blueprint $table) {
            $table->dropIndex(['status', 'processing_started_at']);
            $table->dropColumn(['processing_started_at', 'processing_error']);
        });
    }
};
