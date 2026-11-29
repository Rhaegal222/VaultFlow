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
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->text('evidence_snapshot')->nullable();
                $t->string('evidence_snapshot_digest', 64)->nullable();
            });
            DB::statement("ALTER TABLE {$table} ADD CONSTRAINT p2_decision_snapshot_shape CHECK ((evidence_snapshot IS NULL AND evidence_snapshot_digest IS NULL) OR (evidence_snapshot IS NOT NULL AND length(evidence_snapshot) > 0 AND evidence_snapshot_digest IS NOT NULL AND evidence_snapshot_digest ~ '^[0-9a-f]{64}$'))");
        }
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_decision_snapshot() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.evidence_snapshot IS DISTINCT FROM OLD.evidence_snapshot
       OR NEW.evidence_snapshot_digest IS DISTINCT FROM OLD.evidence_snapshot_digest THEN
        RAISE EXCEPTION 'Decision-time snapshot is immutable' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_decision_snapshot_guard BEFORE UPDATE ON staged_transfer_reconciliations FOR EACH ROW EXECUTE FUNCTION p2_guard_decision_snapshot();
CREATE TRIGGER p2_decision_snapshot_guard BEFORE UPDATE ON staged_transfer_rejections FOR EACH ROW EXECUTE FUNCTION p2_guard_decision_snapshot();
SQL);
    }

    public function down(): void
    {
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            if (DB::table($table)->whereNotNull('evidence_snapshot')->exists()) {
                throw new \RuntimeException('Decision-time evidence requires review before rollback.');
            }
        }
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS p2_decision_snapshot_guard ON {$table}");
            DB::statement("ALTER TABLE {$table} DROP CONSTRAINT p2_decision_snapshot_shape");
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn(['evidence_snapshot', 'evidence_snapshot_digest']));
        }
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_decision_snapshot()');
    }
};
