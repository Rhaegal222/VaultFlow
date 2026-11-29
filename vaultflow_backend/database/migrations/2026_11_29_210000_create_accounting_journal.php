<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_accounts (
                user_id bigint NOT NULL,
                asset_id uuid NOT NULL,
                currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
                currency_scale smallint NOT NULL CHECK (currency_scale BETWEEN 0 AND 18),
                PRIMARY KEY (user_id, asset_id),
                UNIQUE (user_id, asset_id, currency, currency_scale),
                FOREIGN KEY (user_id, asset_id) REFERENCES assets (user_id, id) ON DELETE RESTRICT
            );

            CREATE TABLE ledger_postings (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                operation_key varchar(128) NOT NULL CHECK (length(operation_key) > 0),
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                kind varchar(16) NOT NULL,
                currency varchar(3) NOT NULL,
                currency_scale smallint NOT NULL,
                asset_id uuid NOT NULL,
                delta_minor bigint NOT NULL CHECK (delta_minor >= -9223372036854775807),
                counter_asset_id uuid,
                counter_delta_minor bigint CHECK (counter_delta_minor >= -9223372036854775807),
                booked_on date NOT NULL,
                effective_on date NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                provenance varchar(32) NOT NULL CHECK (provenance = 'manual_declared'),
                contract_version smallint NOT NULL CHECK (contract_version = 1),
                reversal_of uuid,
                encrypted_reason text,
                UNIQUE (user_id, id),
                UNIQUE (user_id, operation_key),
                UNIQUE (user_id, reversal_of),
                FOREIGN KEY (user_id, reversal_of) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                CHECK ((kind = 'reversal' AND reversal_of IS NOT NULL AND encrypted_reason IS NOT NULL)
                    OR (kind <> 'reversal' AND reversal_of IS NULL AND encrypted_reason IS NULL)),
                FOREIGN KEY (user_id, asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, counter_asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                CHECK (booked_on >= effective_on AND (kind = 'reversal' OR booked_on = effective_on)),
                CHECK (
                    (kind = 'reversal' AND ((counter_asset_id IS NULL AND counter_delta_minor IS NULL)
                        OR (counter_asset_id IS NOT NULL AND counter_delta_minor IS NOT NULL
                            AND asset_id <> counter_asset_id AND delta_minor::numeric + counter_delta_minor::numeric = 0)))
                    OR
                    (kind = 'transfer' AND counter_asset_id IS NOT NULL AND counter_delta_minor IS NOT NULL
                        AND asset_id <> counter_asset_id AND delta_minor < 0 AND counter_delta_minor > 0
                        AND delta_minor::numeric + counter_delta_minor::numeric = 0)
                    OR
                    (counter_asset_id IS NULL AND counter_delta_minor IS NULL AND
                        (kind IN ('opening', 'set') OR (kind = 'deposit' AND delta_minor > 0)
                            OR (kind = 'withdrawal' AND delta_minor < 0)))
                )
            );

            CREATE UNIQUE INDEX ledger_single_opening ON ledger_postings (user_id, asset_id) WHERE kind = 'opening';
            CREATE INDEX ledger_primary_history ON ledger_postings (user_id, asset_id, booked_on, recorded_at);
            CREATE INDEX ledger_counter_history ON ledger_postings (user_id, counter_asset_id, booked_on, recorded_at)
                WHERE counter_asset_id IS NOT NULL;

            CREATE OR REPLACE VIEW ledger_entries AS
                SELECT id AS posting_id, user_id, asset_id, currency, currency_scale, delta_minor,
                    booked_on, effective_on, recorded_at, kind, 1 AS leg
                FROM ledger_postings
                UNION ALL
                SELECT id, user_id, counter_asset_id, currency, currency_scale, counter_delta_minor,
                    booked_on, effective_on, recorded_at, kind, 2
                FROM ledger_postings WHERE counter_asset_id IS NOT NULL;

            CREATE OR REPLACE FUNCTION ledger_reject_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Accounting journal records are immutable' USING ERRCODE = '23514';
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_validate_reversal() RETURNS trigger LANGUAGE plpgsql AS $
            DECLARE original ledger_postings%ROWTYPE;
            BEGIN
                IF NEW.kind = 'reversal' THEN
                    SELECT * INTO original FROM ledger_postings WHERE user_id = NEW.user_id AND id = NEW.reversal_of;
                    IF NOT FOUND OR original.kind IN ('opening', 'reversal')
                        OR NEW.asset_id IS DISTINCT FROM original.asset_id
                        OR NEW.counter_asset_id IS DISTINCT FROM original.counter_asset_id
                        OR NEW.currency IS DISTINCT FROM original.currency
                        OR NEW.currency_scale IS DISTINCT FROM original.currency_scale
                        OR NEW.delta_minor IS DISTINCT FROM -original.delta_minor
                        OR NEW.counter_delta_minor IS DISTINCT FROM -original.counter_delta_minor
                        OR NEW.effective_on IS DISTINCT FROM original.effective_on
                        OR NEW.booked_on < original.booked_on THEN
                        RAISE EXCEPTION 'Invalid accounting reversal' USING ERRCODE = '23514';
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $;

            CREATE TRIGGER ledger_postings_reversal BEFORE INSERT ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_reversal();
            CREATE TRIGGER ledger_postings_immutable BEFORE UPDATE OR DELETE ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER ledger_accounts_immutable BEFORE UPDATE OR DELETE ON ledger_accounts
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_postings')->exists() || DB::table('ledger_accounts')->exists()) {
            throw new \RuntimeException('Refusing to remove a populated accounting journal.');
        }
        DB::unprepared('DROP VIEW ledger_entries; DROP TABLE ledger_postings; DROP TABLE ledger_accounts; DROP FUNCTION ledger_reject_mutation(); DROP FUNCTION ledger_validate_reversal();');
    }
};
