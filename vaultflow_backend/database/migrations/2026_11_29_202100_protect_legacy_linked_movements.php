<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Preserve anomalous historical rows; this migration is not a repair or certification.
        DB::statement('CREATE INDEX p2_legacy_inbound_link_idx ON transactions (matched_transfer_id) WHERE matched_transfer_id IS NOT NULL');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_protect_legacy_linked_movement() RETURNS trigger
LANGUAGE plpgsql AS $$
BEGIN
    -- Owner deletion remains governed by the existing user cascade policy.
    IF NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
        IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
        RETURN NEW;
    END IF;
    IF OLD.is_internal_transfer OR OLD.matched_transfer_id IS NOT NULL
       OR EXISTS (SELECT 1 FROM transactions t WHERE t.matched_transfer_id = OLD.id) THEN
        IF TG_OP = 'DELETE' THEN
            RAISE EXCEPTION 'Linked legacy movement requires explicit review' USING ERRCODE = '23514';
        END IF;
        IF ROW(NEW.id, NEW.user_id, NEW.date, NEW.value_date, NEW.amount, NEW.currency, NEW.type,
               NEW.from_asset_id, NEW.to_asset_id, NEW.is_internal_transfer, NEW.matched_transfer_id)
           IS DISTINCT FROM
           ROW(OLD.id, OLD.user_id, OLD.date, OLD.value_date, OLD.amount, OLD.currency, OLD.type,
               OLD.from_asset_id, OLD.to_asset_id, OLD.is_internal_transfer, OLD.matched_transfer_id) THEN
            -- The existing matcher writes the second reciprocal leg after the first.
            -- Permit only that narrow transition on an inbound-only, previously unflagged row.
            IF NOT OLD.is_internal_transfer AND OLD.matched_transfer_id IS NULL
               AND NEW.is_internal_transfer AND NEW.matched_transfer_id IS NOT NULL
               AND ROW(NEW.id, NEW.user_id, NEW.date, NEW.value_date, NEW.amount, NEW.currency, NEW.type,
                       NEW.from_asset_id, NEW.to_asset_id)
                   IS NOT DISTINCT FROM
                   ROW(OLD.id, OLD.user_id, OLD.date, OLD.value_date, OLD.amount, OLD.currency, OLD.type,
                       OLD.from_asset_id, OLD.to_asset_id)
               AND EXISTS (SELECT 1 FROM transactions t WHERE t.id = NEW.matched_transfer_id
                   AND t.user_id = OLD.user_id AND t.is_internal_transfer AND t.matched_transfer_id = OLD.id)
               AND NOT EXISTS (SELECT 1 FROM transactions t WHERE t.matched_transfer_id = OLD.id
                   AND t.id <> NEW.matched_transfer_id) THEN
                RETURN NEW;
            END IF;
            RAISE EXCEPTION 'Linked legacy movement requires explicit review' USING ERRCODE = '23514';
        END IF;
    END IF;
    IF TG_OP = 'DELETE' THEN RETURN OLD; END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_legacy_linked_movement_guard
BEFORE UPDATE OR DELETE ON transactions FOR EACH ROW
EXECUTE FUNCTION p2_protect_legacy_linked_movement();
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS p2_legacy_linked_movement_guard ON transactions');
        DB::statement('DROP FUNCTION IF EXISTS p2_protect_legacy_linked_movement()');
        DB::statement('DROP INDEX IF EXISTS p2_legacy_inbound_link_idx');
    }
};
