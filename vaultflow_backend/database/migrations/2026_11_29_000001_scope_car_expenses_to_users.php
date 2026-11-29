<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('car_expenses', function (Blueprint $table) {
            // Legacy rows remain unassigned and inaccessible until reviewed.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['user_id', 'date']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('car_expense_budget_cents')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('car_expenses', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'date']);
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('car_expense_budget_cents');
        });
    }
};
