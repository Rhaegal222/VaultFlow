<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_transfer_history() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    owner_id bigint;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        RAISE EXCEPTION 'Transfer history is immutable' USING ERRCODE = '23514';
    END IF;
    IF TG_TABLE_NAME IN ('staged_transfer_reconciliations', 'staged_transfer_rejections') THEN
        owner_id := OLD.user_id;
    ELSIF TG_TABLE_NAME = 'staged_transfer_reversals' THEN
        SELECT user_id INTO owner_id FROM staged_transfer_reconciliations WHERE id = OLD.reconciliation_id;
    ELSE
        SELECT user_id INTO owner_id FROM staged_transfer_rejections WHERE id = OLD.rejection_id;
    END IF;
    -- The parent decision may already have disappeared in an authorized
    -- owner cascade. Its own guard rejects deletion while the owner exists.
    IF owner_id IS NULL OR NOT EXISTS (SELECT 1 FROM users WHERE id = owner_id) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Transfer history cannot be deleted while owner exists' USING ERRCODE = '23514';
END;
$$;

CREATE OR REPLACE FUNCTION p2_validate_transfer_event_time() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    parent_time timestamptz;
BEGIN
    IF TG_TABLE_NAME = 'staged_transfer_reversals' THEN
        SELECT decided_at INTO parent_time FROM staged_transfer_reconciliations WHERE id = NEW.reconciliation_id;
        IF parent_time IS NULL OR NEW.reversed_at < parent_time THEN
            RAISE EXCEPTION 'Invalid reversal chronology' USING ERRCODE = '23514';
        END IF;
    ELSIF TG_TABLE_NAME = 'staged_transfer_reopenings' THEN
        SELECT decided_at INTO parent_time FROM staged_transfer_rejections WHERE id = NEW.rejection_id;
        IF parent_time IS NULL OR NEW.reopened_at < parent_time THEN
            RAISE EXCEPTION 'Invalid reopening chronology' USING ERRCODE = '23514';
        END IF;
    ELSE
        SELECT e.reopened_at INTO parent_time FROM staged_transfer_rejections r
            JOIN staged_transfer_reopenings e ON e.rejection_id = r.id
            WHERE r.user_id = NEW.user_id AND r.outflow_row_id = NEW.outflow_row_id AND r.inflow_row_id = NEW.inflow_row_id;
        IF parent_time IS NOT NULL AND NEW.decided_at < parent_time THEN
            RAISE EXCEPTION 'Invalid confirmation chronology' USING ERRCODE = '23514';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM staged_transfer_reversals e JOIN staged_transfer_reconciliations d ON d.id = e.reconciliation_id WHERE e.reversed_at < d.decided_at)
       OR EXISTS (SELECT 1 FROM staged_transfer_reopenings e JOIN staged_transfer_rejections d ON d.id = e.rejection_id WHERE e.reopened_at < d.decided_at)
       OR EXISTS (SELECT 1 FROM staged_transfer_reconciliations c JOIN staged_transfer_rejections r
           ON r.user_id = c.user_id AND r.outflow_row_id = c.outflow_row_id AND r.inflow_row_id = c.inflow_row_id
           LEFT JOIN staged_transfer_reopenings e ON e.rejection_id = r.id
           WHERE e.id IS NULL OR c.decided_at < e.reopened_at OR c.decision_kind = 'exact')
    THEN
        RAISE EXCEPTION 'Existing transfer chronology requires explicit review' USING ERRCODE = '23514';
    END IF;
END;
$$;
SQL);
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections', 'staged_transfer_reversals', 'staged_transfer_reopenings'] as $table) {
            DB::statement("CREATE TRIGGER p2_transfer_history_guard BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_guard_transfer_history()");
        }
        foreach (['staged_transfer_reconciliations', 'staged_transfer_reversals', 'staged_transfer_reopenings'] as $table) {
            DB::statement("CREATE TRIGGER p2_transfer_event_time_guard BEFORE INSERT ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_validate_transfer_event_time()");
        }
    }

    public function down(): void
    {
        foreach (['staged_transfer_reconciliations', 'staged_transfer_rejections', 'staged_transfer_reversals', 'staged_transfer_reopenings'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS p2_transfer_history_guard ON {$table}");
            DB::statement("DROP TRIGGER IF EXISTS p2_transfer_event_time_guard ON {$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_transfer_history()');
        DB::statement('DROP FUNCTION IF EXISTS p2_validate_transfer_event_time()');
    }
};
