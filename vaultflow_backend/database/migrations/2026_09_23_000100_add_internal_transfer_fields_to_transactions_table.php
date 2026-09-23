<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds internal-transfer reconciliation fields used by
     * App\Services\Transactions\TransactionTransferMatchingService: when a bank-to-bank
     * transfer between two of the user's own accounts is imported, it shows
     * up as two separate legs (an EXPENSE-like outflow on the source account
     * and an INCOME-like inflow on the destination account). Once matched,
     * both legs are flagged so they can be excluded from income/expense
     * totals instead of being double counted.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('is_internal_transfer')->default(false)->after('is_reconciled');
            $table->foreignUuid('matched_transfer_id')->nullable()->after('is_internal_transfer')
                ->constrained('transactions')->nullOnDelete();

            $table->index(['user_id', 'is_internal_transfer']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_internal_transfer']);
            $table->dropConstrainedForeignId('matched_transfer_id');
            $table->dropColumn('is_internal_transfer');
        });
    }
};
