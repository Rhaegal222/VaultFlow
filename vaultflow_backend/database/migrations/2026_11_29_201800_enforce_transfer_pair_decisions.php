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
        Schema::create('staged_transfer_reopenings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('rejection_id')->unique()->constrained('staged_transfer_rejections')->cascadeOnDelete();
            $table->string('reason_digest', 64);
            $table->text('encrypted_reason');
            $table->timestampTz('reopened_at');
        });
        DB::statement("ALTER TABLE staged_transfer_reopenings ADD CONSTRAINT p2_reopening_reason CHECK (reason_digest ~ '^[0-9a-f]{64}$' AND length(encrypted_reason) > 0)");
        Schema::create('p2_transfer_pair_decisions', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('outflow_row_id')->constrained('statement_import_rows')->cascadeOnDelete();
            $table->foreignUuid('inflow_row_id')->constrained('statement_import_rows')->cascadeOnDelete();
            $table->uuid('decision_id');
            $table->string('role', 16);
            $table->primary(['user_id', 'outflow_row_id', 'inflow_row_id'], 'p2_transfer_pair_decision_key');
        });
        DB::statement("ALTER TABLE p2_transfer_pair_decisions ADD CONSTRAINT p2_pair_decision_role CHECK (role IN ('confirmed','rejected'))");
        // Existing contradictory historical decisions cause a unique violation; do not repair silently.
        DB::statement("INSERT INTO p2_transfer_pair_decisions (user_id,outflow_row_id,inflow_row_id,decision_id,role)
            SELECT user_id,outflow_row_id,inflow_row_id,id,'confirmed' FROM staged_transfer_reconciliations
            UNION ALL SELECT user_id,outflow_row_id,inflow_row_id,id,'rejected' FROM staged_transfer_rejections");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_claim_transfer_pair() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    pair_role text;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        IF NEW.id IS DISTINCT FROM OLD.id OR NEW.user_id IS DISTINCT FROM OLD.user_id
            OR NEW.outflow_row_id IS DISTINCT FROM OLD.outflow_row_id OR NEW.inflow_row_id IS DISTINCT FROM OLD.inflow_row_id THEN
            RAISE EXCEPTION 'Transfer decision identity is immutable' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF TG_TABLE_NAME = 'staged_transfer_reconciliations' THEN
        pair_role := 'confirmed';
        IF EXISTS (
            SELECT 1 FROM staged_transfer_rejections r
            WHERE r.user_id = NEW.user_id AND r.outflow_row_id = NEW.outflow_row_id AND r.inflow_row_id = NEW.inflow_row_id
              AND (NEW.decision_kind = 'exact' OR NOT EXISTS (
                  SELECT 1 FROM staged_transfer_reopenings e WHERE e.rejection_id = r.id))
        ) THEN
            RAISE EXCEPTION 'Rejected pair requires explicit reopening and review' USING ERRCODE = '23514';
        END IF;
    ELSE
        pair_role := 'rejected';
    END IF;
    INSERT INTO p2_transfer_pair_decisions (user_id,outflow_row_id,inflow_row_id,decision_id,role)
        VALUES (NEW.user_id,NEW.outflow_row_id,NEW.inflow_row_id,NEW.id,pair_role);
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_confirmed_pair_claim BEFORE INSERT OR UPDATE ON staged_transfer_reconciliations
    FOR EACH ROW EXECUTE FUNCTION p2_claim_transfer_pair();
CREATE TRIGGER p2_rejected_pair_claim BEFORE INSERT OR UPDATE ON staged_transfer_rejections
    FOR EACH ROW EXECUTE FUNCTION p2_claim_transfer_pair();
CREATE OR REPLACE FUNCTION p2_release_rejected_pair() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    DELETE FROM p2_transfer_pair_decisions p
    USING staged_transfer_rejections r
    WHERE r.id = NEW.rejection_id AND p.user_id = r.user_id AND p.outflow_row_id = r.outflow_row_id
      AND p.inflow_row_id = r.inflow_row_id AND p.decision_id = r.id AND p.role = 'rejected';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'No active rejected pair to reopen' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_reopening_pair_release BEFORE INSERT ON staged_transfer_reopenings
    FOR EACH ROW EXECUTE FUNCTION p2_release_rejected_pair();
SQL);
    }

    public function down(): void
    {
        if (DB::table('staged_transfer_reopenings')->exists()) {
            throw new \RuntimeException('Historical reopenings require review before rollback.');
        }
        DB::unprepared(<<<'SQL'
DROP TRIGGER p2_reopening_pair_release ON staged_transfer_reopenings;
DROP TRIGGER p2_rejected_pair_claim ON staged_transfer_rejections;
DROP TRIGGER p2_confirmed_pair_claim ON staged_transfer_reconciliations;
DROP FUNCTION p2_release_rejected_pair();
DROP FUNCTION p2_claim_transfer_pair();
SQL);
        Schema::dropIfExists('p2_transfer_pair_decisions');
        Schema::dropIfExists('staged_transfer_reopenings');
    }
};
