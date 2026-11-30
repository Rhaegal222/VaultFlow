<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE market_fx_candidates (
    capture_id uuid PRIMARY KEY,
    provider_id varchar(64) NOT NULL,
    provider_version varchar(64) NOT NULL,
    manifest_fingerprint varchar(64) NOT NULL,
    base_currency varchar(3) NOT NULL CHECK (base_currency ~ '^[A-Z]{3}$'),
    quote_currency varchar(3) NOT NULL CHECK (quote_currency ~ '^[A-Z]{3}$'),
    delivery varchar(16) NOT NULL CHECK (delivery IN ('realtime','delayed','historical')),
    rate varchar(49) NOT NULL CHECK (p4_positive_catalog_decimal(rate)),
    reference_on date,
    effective_at timestamptz,
    provider_at timestamptz,
    published_at timestamptz,
    acquired_at timestamptz NOT NULL,
    known_at timestamptz NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    response_digest varchar(64) CHECK (response_digest ~ '^[a-f0-9]{64}$'),
    requested_effective_cutoff timestamptz NOT NULL,
    requested_knowledge_cutoff timestamptz NOT NULL,
    FOREIGN KEY (provider_id,provider_version,manifest_fingerprint)
        REFERENCES market_provider_manifest_bindings(provider_id,provider_version,fingerprint),
    CHECK (base_currency <> quote_currency),
    CHECK ((reference_on IS NOT NULL AND effective_at IS NULL AND delivery = 'historical'
            AND isfinite(reference_on) AND reference_on BETWEEN DATE '0001-01-01' AND DATE '9999-12-31'
            AND reference_on <= (acquired_at AT TIME ZONE 'UTC')::date
            AND reference_on <= (requested_effective_cutoff AT TIME ZONE 'UTC')::date)
        OR (reference_on IS NULL AND effective_at IS NOT NULL AND isfinite(effective_at)
            AND effective_at <= acquired_at AND effective_at <= requested_effective_cutoff)),
    CHECK (isfinite(acquired_at) AND isfinite(known_at) AND isfinite(recorded_at)
        AND isfinite(requested_effective_cutoff) AND isfinite(requested_knowledge_cutoff)
        AND acquired_at <= known_at AND known_at <= recorded_at AND known_at <= requested_knowledge_cutoff
        AND (provider_at IS NULL OR (isfinite(provider_at) AND provider_at <= acquired_at))
        AND (published_at IS NULL OR (isfinite(published_at) AND published_at <= acquired_at
            AND (effective_at IS NULL OR published_at >= effective_at))))
);
CREATE INDEX p4_fx_civil_asof ON market_fx_candidates
    (provider_id,provider_version,base_currency,quote_currency,delivery,reference_on DESC,known_at DESC,recorded_at DESC)
    WHERE reference_on IS NOT NULL;
CREATE INDEX p4_fx_instant_asof ON market_fx_candidates
    (provider_id,provider_version,base_currency,quote_currency,delivery,effective_at DESC,known_at DESC,recorded_at DESC)
    WHERE effective_at IS NOT NULL;
CREATE OR REPLACE FUNCTION p4_guard_fx_candidate() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'FX candidate is immutable' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_fx_candidate_guard BEFORE INSERT OR UPDATE OR DELETE ON market_fx_candidates
    FOR EACH ROW EXECUTE FUNCTION p4_guard_fx_candidate();
CREATE TRIGGER p4_fx_candidate_truncate BEFORE TRUNCATE ON market_fx_candidates
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_fx_candidate();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_fx_candidates IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_fx_candidates')->exists()) {
            throw new \RuntimeException('FX candidate history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_fx_candidates; DROP FUNCTION IF EXISTS p4_guard_fx_candidate()');
    }
};
