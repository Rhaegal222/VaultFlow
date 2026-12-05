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
        Schema::create('device_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_label', 255);
            $table->timestampTz('issued_at', 6);
            $table->timestampTz('expires_at', 6);
            $table->timestampTz('revoked_at', 6)->nullable();
            $table->unsignedBigInteger('generation')->default(1);
            $table->index(['user_id', 'revoked_at']);
        });
        DB::statement('ALTER TABLE device_sessions ADD CONSTRAINT device_session_chronology CHECK (expires_at > issued_at AND (revoked_at IS NULL OR revoked_at >= issued_at) AND generation >= 1)');
        Schema::create('device_session_credentials', function (Blueprint $table): void {
            $table->foreignUuid('session_id')->constrained('device_sessions')->cascadeOnDelete();
            $table->foreignId('token_id')->constrained('personal_access_tokens')->cascadeOnDelete();
            $table->string('role', 16);
            $table->primary('token_id');
            $table->unique(['session_id', 'role']);
        });
        DB::statement("ALTER TABLE device_session_credentials ADD CONSTRAINT device_session_credential_role CHECK (role IN ('access', 'refresh'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('device_session_credentials');
        Schema::dropIfExists('device_sessions');
    }
};
