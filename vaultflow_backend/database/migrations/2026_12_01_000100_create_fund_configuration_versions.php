<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE fund_configuration_versions (
                user_id bigint NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                fund_id uuid NOT NULL,
                version integer NOT NULL CHECK (version > 0),
                effective_month date NOT NULL CHECK (EXTRACT(DAY FROM effective_month) = 1),
                status varchar(8) NOT NULL CHECK (status IN ('active', 'archived')),
                mode varchar(11) NOT NULL CHECK (mode IN ('transfer', 'reservation')),
                source_asset_id uuid NOT NULL,
                destination_asset_id uuid,
                currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
                currency_scale smallint NOT NULL CHECK (currency_scale BETWEEN 0 AND 18),
                target_minor bigint NOT NULL CHECK (target_minor >= 0),
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                PRIMARY KEY (user_id, fund_id, version),
                UNIQUE (user_id, fund_id, effective_month),
                FOREIGN KEY (user_id, source_asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts(user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, destination_asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts(user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                CHECK ((mode = 'reservation' AND destination_asset_id IS NULL)
                    OR (mode = 'transfer' AND destination_asset_id IS NOT NULL AND source_asset_id <> destination_asset_id))
            );

            CREATE OR REPLACE FUNCTION p3_validate_fund_configuration() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE previous fund_configuration_versions%ROWTYPE;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO previous FROM fund_configuration_versions
                    WHERE user_id = NEW.user_id AND fund_id = NEW.fund_id ORDER BY version DESC LIMIT 1;
                IF NEW.version::bigint <> COALESCE(previous.version, 0)::bigint + 1
                    OR (previous.version IS NULL AND NEW.status <> 'active')
                    OR (previous.version IS NOT NULL AND (
                        previous.status = 'archived' OR NEW.effective_month <= previous.effective_month
                        OR NEW.currency <> previous.currency OR NEW.currency_scale <> previous.currency_scale
                        OR (NEW.status = 'archived' AND (
                            NEW.mode <> previous.mode OR NEW.source_asset_id <> previous.source_asset_id
                            OR NEW.destination_asset_id IS DISTINCT FROM previous.destination_asset_id
                            OR NEW.target_minor <> previous.target_minor
                        ))
                    ))
                THEN RAISE EXCEPTION 'Invalid fund configuration sequence' USING ERRCODE = '23514'; END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER p3_fund_configuration_guard BEFORE INSERT ON fund_configuration_versions
                FOR EACH ROW EXECUTE FUNCTION p3_validate_fund_configuration();
            CREATE TRIGGER p3_fund_configuration_immutable BEFORE UPDATE OR DELETE ON fund_configuration_versions
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER p3_fund_configuration_no_truncate BEFORE TRUNCATE ON fund_configuration_versions
                FOR EACH STATEMENT EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE fund_configuration_versions IN ACCESS EXCLUSIVE MODE');
        if (DB::table('fund_configuration_versions')->exists()) {
            throw new \RuntimeException('Refusing to remove populated fund configuration history.');
        }
        DB::unprepared('DROP TABLE fund_configuration_versions; DROP FUNCTION p3_validate_fund_configuration();');
    }
};
