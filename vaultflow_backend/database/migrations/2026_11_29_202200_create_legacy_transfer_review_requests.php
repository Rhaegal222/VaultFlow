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
        Schema::create('legacy_transfer_review_requests', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('operation_id');
            $table->text('encrypted_evidence');
            $table->timestampTz('created_at');
            $table->primary(['user_id', 'operation_id'], 'p2_legacy_review_operation');
        });
    }

    public function down(): void
    {
        if (DB::table('legacy_transfer_review_requests')->exists()) {
            throw new \RuntimeException('Legacy transfer review requests require review before rollback.');
        }
        Schema::dropIfExists('legacy_transfer_review_requests');
    }
};
