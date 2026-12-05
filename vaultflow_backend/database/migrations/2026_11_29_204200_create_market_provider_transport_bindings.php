<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE market_provider_manifest_bindings (
    provider_id varchar(64) NOT NULL CHECK (provider_id ~ '^[a-z][a-z0-9_.-]{0,63}$'),
    provider_version varchar(64) NOT NULL CHECK (provider_version ~ '^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$'),
    fingerprint varchar(64) NOT NULL CHECK (fingerprint ~ '^[a-f0-9]{64}$'),
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    PRIMARY KEY (provider_id, provider_version)
);
CREATE TABLE market_provider_quota (
    provider_id varchar(64) PRIMARY KEY CHECK (provider_id ~ '^[a-z][a-z0-9_.-]{0,63}$'),
    minute_window bigint NOT NULL CHECK (minute_window >= 0),
    attempts integer NOT NULL CHECK (attempts BETWEEN 1 AND 1000000)
);
CREATE OR REPLACE FUNCTION p4_guard_provider_manifest() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Provider manifest binding is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p4_provider_manifest_guard BEFORE UPDATE OR DELETE ON market_provider_manifest_bindings
    FOR EACH ROW EXECUTE FUNCTION p4_guard_provider_manifest();
CREATE TRIGGER p4_provider_manifest_truncate BEFORE TRUNCATE ON market_provider_manifest_bindings
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_provider_manifest();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_provider_manifest_bindings, market_provider_quota IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_provider_manifest_bindings')->exists() || DB::table('market_provider_quota')->exists()) {
            throw new \RuntimeException('Provider binding history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_provider_quota, market_provider_manifest_bindings; DROP FUNCTION IF EXISTS p4_guard_provider_manifest()');
    }
};
