<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_period_closures (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                asset_id uuid NOT NULL,
                month_start date NOT NULL CHECK (EXTRACT(DAY FROM month_start) = 1),
                currency varchar(3) NOT NULL,
                currency_scale smallint NOT NULL,
                opening_minor bigint NOT NULL CHECK (opening_minor >= -9223372036854775807),
                closing_minor bigint NOT NULL CHECK (closing_minor >= -9223372036854775807),
                entry_count bigint NOT NULL CHECK (entry_count >= 0),
                operation_key varchar(128) NOT NULL CHECK (length(operation_key) > 0),
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                encrypted_reason text NOT NULL,
                basis varchar(32) NOT NULL CHECK (basis = 'journal_only'),
                closed_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, asset_id, month_start),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT
            );

            CREATE OR REPLACE FUNCTION ledger_validate_period_close() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE
                previous_month date;
                first_date date;
                first_amount bigint;
                opening_value numeric;
                closing_value numeric;
                movement_count bigint;
                next_month date;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                next_month := (NEW.month_start + interval '1 month')::date;
                IF next_month > (clock_timestamp() AT TIME ZONE 'UTC')::date THEN
                    RAISE EXCEPTION 'Cannot close an unfinished journal month' USING ERRCODE = '23514';
                END IF;
                SELECT max(month_start) INTO previous_month FROM ledger_period_closures
                    WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id;
                SELECT booked_on, delta_minor INTO first_date, first_amount FROM ledger_postings
                    WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id AND kind = 'opening';
                IF first_date IS NULL THEN
                    RAISE EXCEPTION 'Missing explicit journal opening' USING ERRCODE = '23514';
                END IF;
                IF previous_month IS NULL THEN
                    IF first_date <> NEW.month_start THEN
                        RAISE EXCEPTION 'First closure requires a month-start opening' USING ERRCODE = '23514';
                    END IF;
                    opening_value := first_amount;
                ELSE
                    IF NEW.month_start <> (previous_month + interval '1 month')::date THEN
                        RAISE EXCEPTION 'Journal months must close in sequence' USING ERRCODE = '23514';
                    END IF;
                    SELECT closing_minor INTO opening_value FROM ledger_period_closures
                        WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id AND month_start = previous_month;
                END IF;
                SELECT sum(delta_minor) INTO closing_value FROM ledger_entries
                    WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id AND booked_on < next_month;
                SELECT count(*) INTO movement_count FROM ledger_entries
                    WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id
                    AND booked_on >= NEW.month_start AND booked_on < next_month AND kind <> 'opening';
                IF NEW.opening_minor IS DISTINCT FROM opening_value OR NEW.closing_minor IS DISTINCT FROM closing_value
                    OR NEW.entry_count IS DISTINCT FROM movement_count THEN
                    RAISE EXCEPTION 'Journal snapshot does not match entries' USING ERRCODE = '23514';
                END IF;
                NEW.closed_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_guard_closed_month() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                IF EXISTS (SELECT 1 FROM ledger_period_closures c WHERE c.user_id = NEW.user_id
                    AND ((c.asset_id = NEW.asset_id AND NEW.booked_on < (c.month_start + interval '1 month')::date)
                        OR (c.asset_id = NEW.counter_asset_id AND COALESCE(NEW.counter_booked_on, NEW.booked_on)
                            < (c.month_start + interval '1 month')::date))) THEN
                    RAISE EXCEPTION 'Journal period is closed' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER ledger_period_close_guard BEFORE INSERT ON ledger_period_closures
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_period_close();
            CREATE TRIGGER ledger_period_immutable BEFORE UPDATE OR DELETE ON ledger_period_closures
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER ledger_postings_period_guard BEFORE INSERT ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_guard_closed_month();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_period_closures')->exists()) {
            throw new \RuntimeException('Refusing to remove populated journal closures.');
        }
        DB::unprepared('DROP TRIGGER ledger_postings_period_guard ON ledger_postings; DROP TABLE ledger_period_closures; DROP FUNCTION ledger_guard_closed_month(); DROP FUNCTION ledger_validate_period_close();');
    }
};
