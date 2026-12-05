<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE market_quote_candidates (
    capture_id uuid PRIMARY KEY,
    instrument_id varchar(128) NOT NULL,
    instrument_version integer NOT NULL,
    provider_id varchar(64) NOT NULL,
    provider_version varchar(64) NOT NULL,
    manifest_fingerprint varchar(64) NOT NULL,
    currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
    quote_type varchar(16) NOT NULL CHECK (quote_type IN ('spot', 'bid', 'ask', 'clean', 'dirty')),
    price varchar(49) NOT NULL CHECK (p4_positive_catalog_decimal(price)),
    effective_at timestamptz NOT NULL,
    provider_at timestamptz,
    published_at timestamptz,
    acquired_at timestamptz NOT NULL,
    known_at timestamptz NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    FOREIGN KEY (instrument_id, instrument_version) REFERENCES instrument_catalog_versions (instrument_id, version),
    FOREIGN KEY (provider_id, provider_version, manifest_fingerprint)
        REFERENCES market_provider_manifest_bindings (provider_id, provider_version, fingerprint),
    CHECK (isfinite(effective_at) AND isfinite(acquired_at) AND isfinite(known_at)
        AND isfinite(recorded_at) AND (provider_at IS NULL OR isfinite(provider_at))
        AND (published_at IS NULL OR isfinite(published_at))),
    CHECK (effective_at <= acquired_at AND acquired_at <= known_at AND known_at <= recorded_at
        AND (provider_at IS NULL OR provider_at <= acquired_at)
        AND (published_at IS NULL OR (effective_at <= published_at AND published_at <= acquired_at)))
);
CREATE INDEX p4_quote_candidates_asof ON market_quote_candidates
    (instrument_id, instrument_version, provider_id, provider_version, currency, quote_type,
        effective_at DESC, known_at DESC, recorded_at DESC, capture_id);
CREATE OR REPLACE FUNCTION p4_guard_quote_candidate() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'Market quote candidate is immutable' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    IF NOT EXISTS (
        SELECT 1 FROM instrument_catalog_versions i
        WHERE i.instrument_id = NEW.instrument_id AND i.version = NEW.instrument_version
          AND i.currency = NEW.currency AND i.effective_at <= NEW.effective_at
          AND i.known_at <= NEW.known_at AND i.recorded_at <= NEW.recorded_at
    ) THEN
        RAISE EXCEPTION 'Market quote instrument scope mismatch' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_quote_candidate_guard BEFORE INSERT OR UPDATE OR DELETE ON market_quote_candidates
    FOR EACH ROW EXECUTE FUNCTION p4_guard_quote_candidate();
CREATE TRIGGER p4_quote_candidate_truncate BEFORE TRUNCATE ON market_quote_candidates
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_quote_candidate();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_quote_candidates IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_quote_candidates')->exists()) {
            throw new \RuntimeException('Market quote candidate history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_quote_candidates; DROP FUNCTION IF EXISTS p4_guard_quote_candidate()');
    }
};
