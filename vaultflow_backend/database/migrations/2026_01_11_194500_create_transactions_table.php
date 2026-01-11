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
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // Core Data
            $table->date('date'); // Data Contabile
            $table->date('value_date')->nullable(); // Data Valuta
            $table->decimal('amount', 15, 2); // Always positive
            $table->string('type'); // INCOME, EXPENSE, TRANSFER, SET
            $table->string('description');
            $table->string('category_id')->nullable(); // String ID to match frontend generic categories

            // Asset Links
            $table->foreignUuid('from_asset_id')->nullable()->constrained('assets')->nullOnDelete();
            $table->foreignUuid('to_asset_id')->nullable()->constrained('assets')->nullOnDelete();

            // Metadata & Reconciliation
            $table->boolean('is_reconciled')->default(false);
            $table->string('import_source')->default('MANUAL'); // MANUAL, CSV, OFX
            $table->string('import_ref')->nullable();
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
