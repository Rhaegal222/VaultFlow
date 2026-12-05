<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE budget_plan_versions (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                plan_id uuid NOT NULL,
                version integer NOT NULL CHECK (version > 0),
                effective_month date NOT NULL CHECK (EXTRACT(DAY FROM effective_month) = 1),
                operation_key varchar(128) NOT NULL,
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                encrypted_payload text NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, plan_id, version),
                UNIQUE (user_id, plan_id, effective_month),
                UNIQUE (user_id, operation_key)
            );
            CREATE OR REPLACE FUNCTION budget_validate_plan_version() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE previous budget_plan_versions%ROWTYPE;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO previous FROM budget_plan_versions WHERE user_id = NEW.user_id AND plan_id = NEW.plan_id
                    ORDER BY version DESC LIMIT 1;
                IF NEW.version::bigint <> COALESCE(previous.version, 0)::bigint + 1
                    OR (previous.id IS NOT NULL AND NEW.effective_month <= previous.effective_month)
                THEN RAISE EXCEPTION 'Invalid budget plan version' USING ERRCODE = '23514'; END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER budget_plan_version_guard BEFORE INSERT ON budget_plan_versions
                FOR EACH ROW EXECUTE FUNCTION budget_validate_plan_version();
            CREATE TRIGGER budget_plan_version_immutable BEFORE UPDATE OR DELETE ON budget_plan_versions
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('budget_plan_versions')->exists()) {
            throw new \RuntimeException('Refusing to remove populated budget plan history.');
        }
        DB::unprepared('DROP TABLE budget_plan_versions; DROP FUNCTION budget_validate_plan_version();');
    }
};
