<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->unique(['user_id', 'id'], 'p2_legacy_tx_owner_identity'));
        Schema::create('legacy_transfer_quarantine', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('movement_id')->primary();
            $table->uuid('review_operation_id');
            $table->timestampTz('created_at');
            $table->foreign(['user_id', 'movement_id'], 'p2_legacy_hold_movement')
                ->references(['user_id', 'id'])->on('transactions')->cascadeOnDelete();
            $table->foreign(['user_id', 'review_operation_id'], 'p2_legacy_hold_review')
                ->references(['user_id', 'operation_id'])->on('legacy_transfer_review_requests')->restrictOnDelete();
            $table->index(['user_id', 'review_operation_id'], 'p2_legacy_hold_review_idx');
        });
        // User deletion already cascades to both reviews and movements. Defer
        // the review FK so the final transaction state, not cascade order, matters.
        DB::statement('ALTER TABLE legacy_transfer_quarantine DROP CONSTRAINT p2_legacy_hold_review');
        DB::statement('ALTER TABLE legacy_transfer_quarantine ADD CONSTRAINT p2_legacy_hold_review FOREIGN KEY (user_id, review_operation_id) REFERENCES legacy_transfer_review_requests (user_id, operation_id) DEFERRABLE INITIALLY DEFERRED');
    }

    public function down(): void
    {
        if (DB::table('legacy_transfer_quarantine')->exists()) {
            throw new \RuntimeException('Legacy transfer holds require review before rollback.');
        }
        Schema::dropIfExists('legacy_transfer_quarantine');
        Schema::table('transactions', fn (Blueprint $table) => $table->dropUnique('p2_legacy_tx_owner_identity'));
    }
};
