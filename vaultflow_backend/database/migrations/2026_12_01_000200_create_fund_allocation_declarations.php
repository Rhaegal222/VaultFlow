<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE fund_allocation_periods (
                user_id bigint NOT NULL,
                fund_id uuid NOT NULL,
                period_month date NOT NULL CHECK (EXTRACT(DAY FROM period_month) = 1),
                configuration_version integer NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                PRIMARY KEY (user_id, fund_id, period_month),
                FOREIGN KEY (user_id, fund_id, configuration_version)
                    REFERENCES fund_configuration_versions(user_id, fund_id, version) ON DELETE RESTRICT
            );

            CREATE TABLE fund_allocation_declarations (
                user_id bigint NOT NULL,
                operation_id uuid NOT NULL,
                fund_id uuid NOT NULL,
                period_month date NOT NULL,
                amount_minor bigint NOT NULL CHECK (amount_minor > 0),
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                PRIMARY KEY (user_id, operation_id),
                FOREIGN KEY (user_id, fund_id, period_month)
                    REFERENCES fund_allocation_periods(user_id, fund_id, period_month) ON DELETE RESTRICT
            );

            CREATE OR REPLACE FUNCTION p3_guard_fund_allocation_declaration() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE current_config fund_configuration_versions%ROWTYPE;
            DECLARE bound_version integer;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                IF TG_TABLE_NAME = 'fund_allocation_periods' THEN
                    bound_version := NEW.configuration_version;
                ELSE
                    SELECT configuration_version INTO bound_version FROM fund_allocation_periods
                        WHERE user_id = NEW.user_id AND fund_id = NEW.fund_id AND period_month = NEW.period_month;
                END IF;
                SELECT * INTO current_config FROM fund_configuration_versions
                    WHERE user_id = NEW.user_id AND fund_id = NEW.fund_id
                        AND effective_month <= NEW.period_month
                    ORDER BY version DESC LIMIT 1;
                IF bound_version IS NULL OR current_config.version IS NULL
                    OR current_config.status <> 'active' OR bound_version <> current_config.version
                THEN RAISE EXCEPTION 'Invalid fund allocation configuration scope' USING ERRCODE = '23514'; END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER p3_fund_period_guard BEFORE INSERT ON fund_allocation_periods
                FOR EACH ROW EXECUTE FUNCTION p3_guard_fund_allocation_declaration();
            CREATE TRIGGER p3_fund_declaration_guard BEFORE INSERT ON fund_allocation_declarations
                FOR EACH ROW EXECUTE FUNCTION p3_guard_fund_allocation_declaration();
            CREATE TRIGGER p3_fund_period_immutable BEFORE UPDATE OR DELETE ON fund_allocation_periods
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER p3_fund_declaration_immutable BEFORE UPDATE OR DELETE ON fund_allocation_declarations
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER p3_fund_period_no_truncate BEFORE TRUNCATE ON fund_allocation_periods
                FOR EACH STATEMENT EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER p3_fund_declaration_no_truncate BEFORE TRUNCATE ON fund_allocation_declarations
                FOR EACH STATEMENT EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE fund_allocation_periods, fund_allocation_declarations IN ACCESS EXCLUSIVE MODE');
        if (DB::table('fund_allocation_periods')->exists() || DB::table('fund_allocation_declarations')->exists()) {
            throw new \RuntimeException('Refusing to remove populated fund allocation declaration history.');
        }
        DB::unprepared('DROP TABLE fund_allocation_declarations; DROP TABLE fund_allocation_periods; DROP FUNCTION p3_guard_fund_allocation_declaration();');
    }
};
