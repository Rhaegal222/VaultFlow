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
        Schema::create('device_credential_consumptions', function (Blueprint $table): void {
            $table->unsignedBigInteger('token_id')->primary();
            $table->foreignUuid('session_id')->constrained('device_sessions')->cascadeOnDelete();
            $table->unsignedBigInteger('generation');
            $table->string('role', 16);
            $table->char('proof_digest', 64);
            $table->timestampTz('consumed_at', 6);
            $table->timestampTz('original_expires_at', 6);
            $table->string('reason', 16);
            $table->unique(['session_id', 'generation', 'role'], 'device_consumption_generation_role_unique');
        });
        DB::statement("ALTER TABLE device_credential_consumptions ADD CONSTRAINT device_consumption_shape CHECK (generation >= 1 AND role IN ('access', 'refresh') AND reason IN ('rotated', 'revoked') AND proof_digest ~ '^[0-9a-f]{64}$')");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_device_consumption_update() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Device credential consumption is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER device_consumption_update_guard BEFORE UPDATE ON device_credential_consumptions
FOR EACH ROW EXECUTE FUNCTION guard_device_consumption_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('device_credential_consumptions')->exists()) {
            throw new RuntimeException('Device credential consumption history requires review before rollback.');
        }
        Schema::dropIfExists('device_credential_consumptions');
        DB::statement('DROP FUNCTION guard_device_consumption_update()');
    }
};
