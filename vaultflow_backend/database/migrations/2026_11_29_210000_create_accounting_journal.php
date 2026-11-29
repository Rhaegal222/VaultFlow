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
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, counter_asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                CHECK (booked_on = effective_on),
                CHECK (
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

            CREATE VIEW ledger_entries AS
                SELECT id AS posting_id, user_id, asset_id, currency, currency_scale, delta_minor,
                    booked_on, effective_on, recorded_at, kind, 1 AS leg
                FROM ledger_postings
                UNION ALL
                SELECT id, user_id, counter_asset_id, currency, currency_scale, counter_delta_minor,
                    booked_on, effective_on, recorded_at, kind, 2
                FROM ledger_postings WHERE counter_asset_id IS NOT NULL;

            CREATE FUNCTION ledger_reject_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Accounting journal records are immutable' USING ERRCODE = '23514';
            END;
            $$;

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
        DB::unprepared('DROP VIEW ledger_entries; DROP TABLE ledger_postings; DROP TABLE ledger_accounts; DROP FUNCTION ledger_reject_mutation();');
    }
};
