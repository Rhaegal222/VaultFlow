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
        Schema::create('transfer_window_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('version');
            $table->smallInteger('window_days');
            $table->string('payload_digest', 64);
            $table->text('encrypted_reason');
            $table->timestampTz('known_at', 6);
            $table->unique(['user_id', 'version'], 'p2_window_version');
            $table->unique(['user_id', 'id', 'window_days'], 'p2_window_owned_value');
        });
        DB::statement("ALTER TABLE transfer_window_versions ADD CONSTRAINT p2_window_bounds CHECK (version > 0 AND window_days BETWEEN 0 AND 366 AND payload_digest ~ '^[0-9a-f]{64}$')");
        foreach (['staged_transfer_reconciliations' => 'p2_confirmed_window', 'staged_transfer_rejections' => 'p2_rejected_window'] as $name => $constraint) {
            Schema::table($name, function (Blueprint $table) use ($constraint) {
                $table->uuid('transfer_window_id')->nullable();
                $table->foreign(['user_id', 'transfer_window_id', 'window_days'], $constraint)
                    ->references(['user_id', 'id', 'window_days'])->on('transfer_window_versions');
            });
        }
    }

    public function down(): void
    {
        if (DB::table('transfer_window_versions')->exists()) {
            throw new \RuntimeException('Versioned transfer settings require review before rollback.');
        }
        foreach (['staged_transfer_rejections' => 'p2_rejected_window', 'staged_transfer_reconciliations' => 'p2_confirmed_window'] as $name => $constraint) {
            Schema::table($name, function (Blueprint $table) use ($constraint) {
                $table->dropForeign($constraint);
                $table->dropColumn('transfer_window_id');
            });
        }
        Schema::dropIfExists('transfer_window_versions');
    }
};
