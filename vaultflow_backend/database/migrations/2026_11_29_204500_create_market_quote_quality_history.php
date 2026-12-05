<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE market_quote_invalidations (
    capture_id uuid PRIMARY KEY REFERENCES market_quote_candidates(capture_id),
    reason varchar(32) NOT NULL CHECK (reason IN ('source_correction','wrong_scope','integrity','withdrawn')),
    known_at timestamptz NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    CHECK (isfinite(known_at) AND isfinite(recorded_at) AND known_at <= recorded_at)
);
CREATE TABLE market_quote_failures (
    event_id uuid PRIMARY KEY,
    instrument_id varchar(128) NOT NULL,
    instrument_version integer NOT NULL,
    provider_id varchar(64) NOT NULL,
    provider_version varchar(64) NOT NULL,
    manifest_fingerprint varchar(64) NOT NULL,
    currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
    quote_type varchar(16) NOT NULL CHECK (quote_type IN ('spot','bid','ask','clean','dirty')),
    reason varchar(32) NOT NULL CHECK (reason IN ('unregistered','inactive','revoked','unsupported','missing','rate_limited','timeout','temporarily_unavailable','authentication','invalid_response','outside_cutoff','unknown_effective_time')),
    retry_after_seconds integer CHECK (retry_after_seconds BETWEEN 0 AND 86400 AND reason IN ('rate_limited','temporarily_unavailable')),
    attempted_at timestamptz NOT NULL,
    known_at timestamptz NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    FOREIGN KEY (instrument_id,instrument_version) REFERENCES instrument_catalog_versions(instrument_id,version),
    FOREIGN KEY (provider_id,provider_version,manifest_fingerprint)
        REFERENCES market_provider_manifest_bindings(provider_id,provider_version,fingerprint),
    CHECK (isfinite(attempted_at) AND isfinite(known_at) AND isfinite(recorded_at)
        AND attempted_at <= known_at AND known_at <= recorded_at)
);
CREATE INDEX p4_quote_failure_scope ON market_quote_failures
    (instrument_id,instrument_version,provider_id,provider_version,currency,quote_type,attempted_at DESC,known_at DESC,recorded_at DESC);
CREATE OR REPLACE FUNCTION p4_guard_quote_quality_event() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'Market quote quality history is immutable' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    IF TG_TABLE_NAME = 'market_quote_invalidations' THEN
        IF NOT EXISTS (SELECT 1 FROM market_quote_candidates c
            WHERE c.capture_id = NEW.capture_id AND c.known_at <= NEW.known_at) THEN
            RAISE EXCEPTION 'Invalid quote invalidation chronology' USING ERRCODE = '23514';
        END IF;
    ELSE
        IF NOT EXISTS (SELECT 1 FROM instrument_catalog_versions i
            WHERE i.instrument_id = NEW.instrument_id AND i.version = NEW.instrument_version
              AND i.currency = NEW.currency AND i.known_at <= NEW.known_at) THEN
            RAISE EXCEPTION 'Invalid quote failure scope' USING ERRCODE = '23514';
        END IF;
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_quote_invalidations_guard BEFORE INSERT OR UPDATE OR DELETE ON market_quote_invalidations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_quote_quality_event();
CREATE TRIGGER p4_quote_invalidations_truncate BEFORE TRUNCATE ON market_quote_invalidations
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_quote_quality_event();
CREATE TRIGGER p4_quote_failures_guard BEFORE INSERT OR UPDATE OR DELETE ON market_quote_failures
    FOR EACH ROW EXECUTE FUNCTION p4_guard_quote_quality_event();
CREATE TRIGGER p4_quote_failures_truncate BEFORE TRUNCATE ON market_quote_failures
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_quote_quality_event();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_quote_invalidations, market_quote_failures IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_quote_invalidations')->exists() || DB::table('market_quote_failures')->exists()) {
            throw new \RuntimeException('Market quote quality history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_quote_invalidations, market_quote_failures; DROP FUNCTION IF EXISTS p4_guard_quote_quality_event()');
    }
};
