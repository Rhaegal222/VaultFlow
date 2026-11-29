<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE instrument_catalog_versions (
    instrument_id varchar(128) NOT NULL CHECK (instrument_id ~ '^[A-Za-z0-9][A-Za-z0-9._:-]{0,127}$'),
    version integer NOT NULL CHECK (version > 0),
    asset_class varchar(64) NOT NULL CHECK (asset_class ~ '^[a-z][a-z0-9_.-]{0,63}$'),
    currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
    market varchar(64) NOT NULL CHECK (market ~ '^[A-Z0-9][A-Z0-9._:-]{0,63}$'),
    ticker varchar(128) CHECK (ticker ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$'),
    external_identifiers jsonb NOT NULL CHECK (jsonb_typeof(external_identifiers) = 'object'),
    status varchar(16) NOT NULL CHECK (status IN ('active', 'delisted')),
    effective_at timestamptz NOT NULL CHECK (isfinite(effective_at)),
    known_at timestamptz NOT NULL CHECK (isfinite(known_at)),
    source varchar(128) NOT NULL CHECK (source ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$'),
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    PRIMARY KEY (instrument_id, version),
    CHECK (known_at <= recorded_at)
);
CREATE INDEX p4_catalog_asof ON instrument_catalog_versions (instrument_id, effective_at DESC, version DESC, known_at);
CREATE INDEX p4_catalog_ticker ON instrument_catalog_versions (market, ticker);
CREATE INDEX p4_catalog_external ON instrument_catalog_versions USING gin (external_identifiers jsonb_path_ops);

CREATE OR REPLACE FUNCTION p4_guard_instrument_catalog_version() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    previous_version integer;
    previous_known timestamptz;
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'Instrument catalog history is immutable' USING ERRCODE = '23514';
    END IF;
    -- Serialize writers for the same canonical instrument, including initial insertion.
    PERFORM pg_advisory_xact_lock(hashtextextended('p4-instrument:' || NEW.instrument_id, 0));
    SELECT version, known_at INTO previous_version, previous_known
        FROM instrument_catalog_versions WHERE instrument_id = NEW.instrument_id
        ORDER BY version DESC LIMIT 1;
    IF NEW.version::bigint <> COALESCE(previous_version::bigint, 0) + 1
       OR (previous_known IS NOT NULL AND NEW.known_at < previous_known) THEN
        RAISE EXCEPTION 'Invalid instrument catalog revision sequence' USING ERRCODE = '23514';
    END IF;
    IF jsonb_typeof(NEW.external_identifiers) IS DISTINCT FROM 'object' THEN
        RAISE EXCEPTION 'Invalid instrument identifiers' USING ERRCODE = '23514';
    END IF;
    IF (SELECT count(*) FROM jsonb_object_keys(NEW.external_identifiers)) > 32
       OR EXISTS (
           SELECT 1 FROM jsonb_each(NEW.external_identifiers) AS entry
           WHERE entry.key !~ '^[a-z][a-z0-9_.-]{0,63}$'
             OR jsonb_typeof(entry.value) <> 'string'
             OR (entry.value #>> '{}') !~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$'
       ) THEN
        RAISE EXCEPTION 'Invalid instrument identifiers' USING ERRCODE = '23514';
    END IF;
    -- Ingestion time is assigned by the database, never by the caller.
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_instrument_catalog_guard
    BEFORE INSERT OR UPDATE OR DELETE ON instrument_catalog_versions
    FOR EACH ROW EXECUTE FUNCTION p4_guard_instrument_catalog_version();
CREATE TRIGGER p4_instrument_catalog_truncate_guard
    BEFORE TRUNCATE ON instrument_catalog_versions
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_instrument_catalog_version();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE instrument_catalog_versions IN ACCESS EXCLUSIVE MODE');
        if (DB::table('instrument_catalog_versions')->exists()) {
            throw new \RuntimeException('Instrument catalog history requires review before rollback.');
        }
        DB::statement('DROP TABLE instrument_catalog_versions');
        DB::statement('DROP FUNCTION IF EXISTS p4_guard_instrument_catalog_version()');
    }
};
