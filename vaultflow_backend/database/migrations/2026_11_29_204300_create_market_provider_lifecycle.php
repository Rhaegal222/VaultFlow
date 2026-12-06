<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE market_provider_manifest_bindings
    ADD CONSTRAINT p4_provider_binding_exact UNIQUE (provider_id, provider_version, fingerprint);
CREATE TABLE market_provider_activations (
    provider_id varchar(64) NOT NULL,
    provider_version varchar(64) NOT NULL,
    fingerprint varchar(64) NOT NULL,
    requests_per_minute integer NOT NULL CHECK (requests_per_minute BETWEEN 1 AND 1000000),
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    PRIMARY KEY (provider_id, provider_version),
    UNIQUE (provider_id, provider_version, fingerprint),
    FOREIGN KEY (provider_id, provider_version, fingerprint)
        REFERENCES market_provider_manifest_bindings (provider_id, provider_version, fingerprint)
);
CREATE TABLE market_provider_revocations (
    provider_id varchar(64) NOT NULL,
    provider_version varchar(64) NOT NULL,
    fingerprint varchar(64) NOT NULL,
    reason varchar(32) NOT NULL CHECK (reason IN ('security', 'configuration', 'retired', 'entitlement')),
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    PRIMARY KEY (provider_id, provider_version),
    FOREIGN KEY (provider_id, provider_version, fingerprint)
        REFERENCES market_provider_manifest_bindings (provider_id, provider_version, fingerprint)
);
CREATE OR REPLACE FUNCTION p4_guard_provider_lifecycle_insert() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    PERFORM pg_advisory_xact_lock(hashtextextended('p4-provider-quota:' || NEW.provider_id, 0));
    IF TG_TABLE_NAME = 'market_provider_activations' AND EXISTS (
        SELECT 1 FROM market_provider_revocations WHERE provider_id = NEW.provider_id AND provider_version = NEW.provider_version
    ) THEN
        RAISE EXCEPTION 'Revoked provider version cannot activate' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_provider_activation_insert BEFORE INSERT ON market_provider_activations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_provider_lifecycle_insert();
CREATE TRIGGER p4_provider_revocation_insert BEFORE INSERT ON market_provider_revocations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_provider_lifecycle_insert();
CREATE TRIGGER p4_provider_activation_immutable BEFORE UPDATE OR DELETE ON market_provider_activations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_provider_manifest();
CREATE TRIGGER p4_provider_activation_truncate BEFORE TRUNCATE ON market_provider_activations
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_provider_manifest();
CREATE TRIGGER p4_provider_revocation_immutable BEFORE UPDATE OR DELETE ON market_provider_revocations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_provider_manifest();
CREATE TRIGGER p4_provider_revocation_truncate BEFORE TRUNCATE ON market_provider_revocations
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_provider_manifest();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_provider_manifest_bindings, market_provider_activations, market_provider_revocations IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_provider_activations')->exists() || DB::table('market_provider_revocations')->exists()) {
            throw new \RuntimeException('Provider lifecycle history requires review before rollback.');
        }
        // Even a bound-only catalog must not revert to the old implicit activation semantics.
        if (DB::table('market_provider_manifest_bindings')->exists()) {
            throw new \RuntimeException('Provider lifecycle history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_provider_revocations, market_provider_activations; DROP FUNCTION IF EXISTS p4_guard_provider_lifecycle_insert(); ALTER TABLE market_provider_manifest_bindings DROP CONSTRAINT p4_provider_binding_exact');
    }
};
