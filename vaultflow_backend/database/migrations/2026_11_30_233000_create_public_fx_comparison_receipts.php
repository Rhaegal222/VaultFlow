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
        Schema::create('public_fx_comparison_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Historical asset identity remains available after asset deletion.
            $table->uuid('asset_id');
            $table->uuid('command_id');
            $table->timestampTz('captured_at', 6);
            $table->string('request_digest', 64);
            $table->string('evidence_digest', 64);
            $table->text('encrypted_evidence');
            $table->unique(['user_id', 'command_id']);
        });
        DB::statement("ALTER TABLE public_fx_comparison_receipts ADD CONSTRAINT p2_public_fx_receipt_shape CHECK (request_digest ~ '^[0-9a-f]{64}$' AND evidence_digest ~ '^[0-9a-f]{64}$' AND length(encrypted_evidence) BETWEEN 1 AND 100000)");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_public_fx_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NOT EXISTS (SELECT 1 FROM assets WHERE id = NEW.asset_id AND user_id = NEW.user_id)
        THEN RAISE EXCEPTION 'Invalid FX receipt owner scope' USING ERRCODE = '23514'; END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Public FX comparison history is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p2_public_fx_receipt_guard BEFORE INSERT OR UPDATE OR DELETE ON public_fx_comparison_receipts
    FOR EACH ROW EXECUTE FUNCTION p2_guard_public_fx_receipt();
CREATE TRIGGER p2_public_fx_receipt_truncate_guard BEFORE TRUNCATE ON public_fx_comparison_receipts
    FOR EACH STATEMENT EXECUTE FUNCTION p2_guard_public_fx_receipt();
SQL);
    }

    public function down(): void
    {
        if (DB::table('public_fx_comparison_receipts')->exists()) {
            throw new \RuntimeException('Public FX comparison evidence requires review before rollback.');
        }
        Schema::dropIfExists('public_fx_comparison_receipts');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_public_fx_receipt()');
    }
};
