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
        Schema::create('legacy_transaction_import_receipts', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('operation_id');
            $table->text('encrypted_receipt');
            $table->timestampTz('created_at');
            $table->primary(['user_id', 'operation_id'], 'p2_legacy_import_operation');
        });
    }

    public function down(): void
    {
        if (DB::table('legacy_transaction_import_receipts')->exists()) {
            throw new \RuntimeException('Legacy import receipts require review before rollback.');
        }
        Schema::dropIfExists('legacy_transaction_import_receipts');
    }
};
