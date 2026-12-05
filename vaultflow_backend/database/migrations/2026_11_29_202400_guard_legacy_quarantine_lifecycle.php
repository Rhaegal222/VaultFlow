<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_legacy_review_history() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Legacy review history is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p2_legacy_review_history_guard
BEFORE UPDATE OR DELETE ON legacy_transfer_review_requests
FOR EACH ROW EXECUTE FUNCTION p2_guard_legacy_review_history();

CREATE OR REPLACE FUNCTION p2_guard_legacy_quarantine() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
    movement transactions%ROWTYPE;
    peer transactions%ROWTYPE;
BEGIN
    IF TG_OP <> 'INSERT' THEN
        IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
            RETURN OLD;
        END IF;
        RAISE EXCEPTION 'Legacy quarantine requires an audited lifecycle command' USING ERRCODE = '23514';
    END IF;
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    SELECT * INTO movement FROM transactions WHERE id = NEW.movement_id AND user_id = NEW.user_id FOR UPDATE;
    IF NOT FOUND OR NOT movement.is_internal_transfer THEN
        RAISE EXCEPTION 'Invalid legacy hold movement' USING ERRCODE = '23514';
    END IF;
    IF movement.matched_transfer_id IS NULL THEN
        IF EXISTS (SELECT 1 FROM transactions WHERE matched_transfer_id = movement.id) THEN
            RAISE EXCEPTION 'Unresolved legacy link scope' USING ERRCODE = '23514';
        END IF;
    ELSE
        SELECT * INTO peer FROM transactions WHERE id = movement.matched_transfer_id AND user_id = NEW.user_id FOR UPDATE;
        IF NOT FOUND OR peer.id = movement.id OR NOT peer.is_internal_transfer
           OR peer.matched_transfer_id IS DISTINCT FROM movement.id
           OR EXISTS (SELECT 1 FROM transactions WHERE matched_transfer_id = movement.id AND id <> peer.id)
           OR EXISTS (SELECT 1 FROM transactions WHERE matched_transfer_id = peer.id AND id <> movement.id) THEN
            RAISE EXCEPTION 'Unresolved legacy link scope' USING ERRCODE = '23514';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_legacy_quarantine_guard
BEFORE INSERT OR UPDATE OR DELETE ON legacy_transfer_quarantine
FOR EACH ROW EXECUTE FUNCTION p2_guard_legacy_quarantine();

CREATE OR REPLACE FUNCTION p2_check_legacy_quarantine_group() RETURNS trigger
LANGUAGE plpgsql AS $$
DECLARE
    peer_id uuid;
    member_count bigint;
BEGIN
    SELECT matched_transfer_id INTO peer_id FROM transactions WHERE id = NEW.movement_id;
    SELECT count(*) INTO member_count FROM legacy_transfer_quarantine
        WHERE user_id = NEW.user_id AND review_operation_id = NEW.review_operation_id;
    IF peer_id IS NULL THEN
        IF member_count <> 1 THEN
            RAISE EXCEPTION 'Invalid legacy hold group' USING ERRCODE = '23514';
        END IF;
    ELSE
        IF member_count <> 2 OR NOT EXISTS (
            SELECT 1 FROM legacy_transfer_quarantine WHERE movement_id = peer_id
                AND user_id = NEW.user_id AND review_operation_id = NEW.review_operation_id
        ) THEN
            RAISE EXCEPTION 'Incomplete reciprocal legacy hold' USING ERRCODE = '23514';
        END IF;
    END IF;
    RETURN NULL;
END;
$$;
CREATE CONSTRAINT TRIGGER p2_legacy_quarantine_group
AFTER INSERT ON legacy_transfer_quarantine DEFERRABLE INITIALLY DEFERRED
FOR EACH ROW EXECUTE FUNCTION p2_check_legacy_quarantine_group();

CREATE OR REPLACE FUNCTION p2_prevent_new_inbound_to_held_legacy() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.matched_transfer_id IS NULL THEN RETURN NEW; END IF;
    IF TG_OP = 'UPDATE' THEN
        IF NEW.matched_transfer_id IS NOT DISTINCT FROM OLD.matched_transfer_id THEN RETURN NEW; END IF;
    END IF;
    -- Serialize with quarantine's movement row lock before checking its hold.
    PERFORM 1 FROM transactions WHERE id = NEW.matched_transfer_id FOR UPDATE;
    IF EXISTS (SELECT 1 FROM legacy_transfer_quarantine WHERE movement_id = NEW.matched_transfer_id) THEN
        RAISE EXCEPTION 'Held legacy movement cannot receive a new link' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_legacy_hold_inbound_guard
BEFORE INSERT OR UPDATE OF matched_transfer_id ON transactions
FOR EACH ROW EXECUTE FUNCTION p2_prevent_new_inbound_to_held_legacy();
SQL);
        // Existing rows must already satisfy the same group shape; fail closed
        // rather than rewriting historic evidence.
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM legacy_transfer_quarantine h JOIN transactions t ON t.id = h.movement_id
        WHERE NOT t.is_internal_transfer
        OR (t.matched_transfer_id IS NULL AND (
            EXISTS (SELECT 1 FROM transactions x WHERE x.matched_transfer_id = t.id)
            OR (SELECT count(*) FROM legacy_transfer_quarantine q WHERE q.user_id = h.user_id AND q.review_operation_id = h.review_operation_id) <> 1
        ))
        OR (t.matched_transfer_id IS NOT NULL AND (
            t.matched_transfer_id = t.id
            OR NOT EXISTS (SELECT 1 FROM legacy_transfer_quarantine q JOIN transactions p ON p.id = q.movement_id
                WHERE q.movement_id = t.matched_transfer_id AND q.user_id = h.user_id
                AND q.review_operation_id = h.review_operation_id AND p.is_internal_transfer AND p.matched_transfer_id = t.id)
            OR EXISTS (SELECT 1 FROM transactions x WHERE x.matched_transfer_id = t.id AND x.id <> t.matched_transfer_id)
            OR (SELECT count(*) FROM legacy_transfer_quarantine q WHERE q.user_id = h.user_id AND q.review_operation_id = h.review_operation_id) <> 2
        ))
    ) THEN
        RAISE EXCEPTION 'Historical quarantine requires explicit review';
    END IF;
END;
$$;
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS p2_legacy_hold_inbound_guard ON transactions');
        DB::statement('DROP TRIGGER IF EXISTS p2_legacy_quarantine_group ON legacy_transfer_quarantine');
        DB::statement('DROP TRIGGER IF EXISTS p2_legacy_quarantine_guard ON legacy_transfer_quarantine');
        DB::statement('DROP TRIGGER IF EXISTS p2_legacy_review_history_guard ON legacy_transfer_review_requests');
        foreach (['p2_prevent_new_inbound_to_held_legacy', 'p2_check_legacy_quarantine_group', 'p2_guard_legacy_quarantine', 'p2_guard_legacy_review_history'] as $function) {
            DB::statement("DROP FUNCTION IF EXISTS {$function}()");
        }
    }
};
