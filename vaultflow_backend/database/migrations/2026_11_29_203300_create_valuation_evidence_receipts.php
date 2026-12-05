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
        Schema::create('valuation_evidence_receipts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Historical identity, not a foreign key to a mutable current asset.
            $table->uuid('asset_id');
            $table->uuid('command_id');
            $table->timestampTz('captured_at', 6);
            $table->string('request_digest', 64);
            $table->string('evidence_digest', 64);
            $table->text('encrypted_evidence');
            $table->unique(['user_id', 'command_id']);
        });
        DB::statement("ALTER TABLE valuation_evidence_receipts ADD CONSTRAINT p2_valuation_receipt_shape CHECK (request_digest ~ '^[0-9a-f]{64}$' AND evidence_digest ~ '^[0-9a-f]{64}$' AND length(encrypted_evidence) > 0)");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_valuation_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NOT EXISTS (SELECT 1 FROM assets WHERE id = NEW.asset_id AND user_id = NEW.user_id)
        THEN RAISE EXCEPTION 'Invalid valuation receipt owner scope' USING ERRCODE = '23514'; END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Valuation receipt history is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p2_valuation_receipt_guard BEFORE INSERT OR UPDATE OR DELETE ON valuation_evidence_receipts
    FOR EACH ROW EXECUTE FUNCTION p2_guard_valuation_receipt();
SQL);
    }

    public function down(): void
    {
        if (DB::table('valuation_evidence_receipts')->exists()) {
            throw new \RuntimeException('Valuation receipt evidence requires review before rollback.');
        }
        Schema::dropIfExists('valuation_evidence_receipts');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_valuation_receipt()');
    }
};
