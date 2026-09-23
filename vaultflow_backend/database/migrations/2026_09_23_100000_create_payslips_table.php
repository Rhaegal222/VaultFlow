<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payslips', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('month'); // First day of the month the payslip refers to
            $table->string('employer');
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('worked_hours', 6, 2)->nullable();
            $table->decimal('inps_contribution', 12, 2)->nullable();
            $table->decimal('irpef_withholding', 12, 2)->nullable();
            $table->json('raw_extracted_json')->nullable(); // Full LLM extraction payload
            $table->string('source_file_name')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payslips');
    }
};
