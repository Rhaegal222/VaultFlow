<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p4_valid_catalog_isin(candidate text) RETURNS boolean
LANGUAGE plpgsql IMMUTABLE STRICT AS $$
DECLARE
    digits text := '';
    ch text;
    value integer;
    total integer := 0;
    doubled boolean := false;
BEGIN
    IF candidate !~ '^[A-Z]{2}[A-Z0-9]{9}[0-9]$' THEN RETURN false; END IF;
    FOR i IN 1..length(candidate) LOOP
        ch := substr(candidate, i, 1);
        digits := digits || CASE WHEN ch ~ '^[0-9]$' THEN ch ELSE (ascii(ch) - 55)::text END;
    END LOOP;
    FOR i IN REVERSE length(digits)..1 LOOP
        value := substr(digits, i, 1)::integer * CASE WHEN doubled THEN 2 ELSE 1 END;
        total := total + CASE WHEN value > 9 THEN value - 9 ELSE value END;
        doubled := NOT doubled;
    END LOOP;
    RETURN total % 10 = 0;
END;
$$;

CREATE OR REPLACE FUNCTION p4_positive_catalog_decimal(candidate text) RETURNS boolean
LANGUAGE sql IMMUTABLE STRICT AS $$
    SELECT candidate ~ '^(0|[1-9][0-9]{0,29})([.][0-9]{1,18})?$'
       AND candidate ~ '[1-9]'
$$;

ALTER TABLE instrument_catalog_versions
    ADD COLUMN issuer_id varchar(128),
    ADD COLUMN quote_convention varchar(32),
    ADD COLUMN nominal_value varchar(49),
    ADD COLUMN nominal_currency varchar(3),
    ADD COLUMN quantity_scale smallint,
    ADD COLUMN tick_size varchar(49),
    ADD COLUMN lot_size varchar(49),
    ADD COLUMN contract_multiplier varchar(49),
    ADD COLUMN maturity_on date,
    ADD COLUMN expires_at timestamptz,
    ADD COLUMN trading_timezone varchar(128),
    ADD COLUMN calendar_id varchar(128),
    ADD COLUMN calendar_version varchar(128),
    ADD COLUMN source_revision varchar(128),
    ADD COLUMN evidence_digest varchar(64),
    ADD COLUMN published_at timestamptz,
    ADD CONSTRAINT p4_catalog_isin CHECK (NOT (external_identifiers ? 'isin') OR p4_valid_catalog_isin(external_identifiers ->> 'isin')),
    ADD CONSTRAINT p4_catalog_terms_quote CHECK (
        quote_convention IS NULL OR quote_convention IN ('currency_per_unit', 'percent_of_nominal', 'index_points')
    ),
    ADD CONSTRAINT p4_catalog_terms_nominal CHECK (
        (nominal_value IS NULL) = (nominal_currency IS NULL)
        AND (nominal_value IS NULL OR p4_positive_catalog_decimal(nominal_value))
        AND (nominal_currency IS NULL OR nominal_currency ~ '^[A-Z]{3}$')
        AND (quote_convention IS DISTINCT FROM 'percent_of_nominal' OR nominal_value IS NOT NULL)
    ),
    ADD CONSTRAINT p4_catalog_terms_precision CHECK (
        (quantity_scale IS NULL OR quantity_scale BETWEEN 0 AND 18)
        AND (tick_size IS NULL OR p4_positive_catalog_decimal(tick_size))
        AND (lot_size IS NULL OR p4_positive_catalog_decimal(lot_size))
        AND (contract_multiplier IS NULL OR p4_positive_catalog_decimal(contract_multiplier))
        AND (quantity_scale IS NULL OR lot_size IS NULL
            OR length(rtrim(split_part(lot_size, '.', 2), '0')) <= quantity_scale)
    ),
    ADD CONSTRAINT p4_catalog_terms_dates CHECK (
        (maturity_on IS NULL OR (isfinite(maturity_on) AND maturity_on BETWEEN DATE '0001-01-01' AND DATE '9999-12-31'))
        AND (expires_at IS NULL OR isfinite(expires_at))
        AND (published_at IS NULL OR (isfinite(published_at) AND published_at <= known_at))
    ),
    ADD CONSTRAINT p4_catalog_terms_calendar CHECK (
        (calendar_id IS NULL) = (calendar_version IS NULL)
        AND (calendar_id IS NULL OR trading_timezone IS NOT NULL)
    ),
    ADD CONSTRAINT p4_catalog_terms_provenance CHECK (
        (source_revision IS NULL) = (evidence_digest IS NULL)
        AND (evidence_digest IS NULL OR evidence_digest ~ '^[a-f0-9]{64}$')
    );

ALTER TABLE instrument_catalog_versions ADD CONSTRAINT p4_catalog_terms_identifiers CHECK (
    (issuer_id IS NULL OR issuer_id ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$')
    AND (calendar_id IS NULL OR calendar_id ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$')
    AND (calendar_version IS NULL OR calendar_version ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$')
    AND (source_revision IS NULL OR source_revision ~ '^[A-Za-z0-9][A-Za-z0-9._:/-]{0,127}$')
);

CREATE OR REPLACE FUNCTION p4_guard_catalog_timezone() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.trading_timezone IS NOT NULL AND (
        NEW.trading_timezone !~ '^(UTC|[A-Za-z_]+(/[A-Za-z0-9_+.-]+)+)$'
        OR NOT EXISTS (SELECT 1 FROM pg_timezone_names WHERE name = NEW.trading_timezone)
    ) THEN
        RAISE EXCEPTION 'Invalid instrument trading timezone' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_catalog_timezone_guard BEFORE INSERT ON instrument_catalog_versions
    FOR EACH ROW EXECUTE FUNCTION p4_guard_catalog_timezone();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE instrument_catalog_versions IN ACCESS EXCLUSIVE MODE');
        if (DB::table('instrument_catalog_versions')->exists()) {
            throw new \RuntimeException('Instrument catalog metadata requires review before rollback.');
        }
        DB::unprepared(<<<'SQL'
DROP TRIGGER p4_catalog_timezone_guard ON instrument_catalog_versions;
ALTER TABLE instrument_catalog_versions
    DROP CONSTRAINT p4_catalog_isin,
    DROP CONSTRAINT p4_catalog_terms_identifiers,
    DROP CONSTRAINT p4_catalog_terms_quote,
    DROP CONSTRAINT p4_catalog_terms_nominal,
    DROP CONSTRAINT p4_catalog_terms_precision,
    DROP CONSTRAINT p4_catalog_terms_dates,
    DROP CONSTRAINT p4_catalog_terms_calendar,
    DROP CONSTRAINT p4_catalog_terms_provenance,
    DROP COLUMN issuer_id, DROP COLUMN quote_convention, DROP COLUMN nominal_value, DROP COLUMN nominal_currency,
    DROP COLUMN quantity_scale, DROP COLUMN tick_size, DROP COLUMN lot_size, DROP COLUMN contract_multiplier,
    DROP COLUMN maturity_on, DROP COLUMN expires_at, DROP COLUMN trading_timezone, DROP COLUMN calendar_id,
    DROP COLUMN calendar_version, DROP COLUMN source_revision, DROP COLUMN evidence_digest, DROP COLUMN published_at;
DROP FUNCTION IF EXISTS p4_guard_catalog_timezone();
DROP FUNCTION IF EXISTS p4_positive_catalog_decimal(text);
DROP FUNCTION IF EXISTS p4_valid_catalog_isin(text);
SQL);
    }
};
