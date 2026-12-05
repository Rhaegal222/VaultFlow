<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE market_fx_invalidations (
    capture_id uuid PRIMARY KEY REFERENCES market_fx_candidates(capture_id),
    reason varchar(32) NOT NULL CHECK (reason IN ('source_correction','wrong_scope','integrity','withdrawn')),
    known_at timestamptz NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    CHECK (isfinite(known_at) AND isfinite(recorded_at) AND known_at <= recorded_at)
);
CREATE OR REPLACE FUNCTION p4_guard_fx_invalidation() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP <> 'INSERT' THEN
        RAISE EXCEPTION 'FX invalidation is immutable' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    IF NOT EXISTS (SELECT 1 FROM market_fx_candidates c
        WHERE c.capture_id = NEW.capture_id AND c.known_at <= NEW.known_at) THEN
        RAISE EXCEPTION 'Invalid FX invalidation chronology' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p4_fx_invalidation_guard BEFORE INSERT OR UPDATE OR DELETE ON market_fx_invalidations
    FOR EACH ROW EXECUTE FUNCTION p4_guard_fx_invalidation();
CREATE TRIGGER p4_fx_invalidation_truncate BEFORE TRUNCATE ON market_fx_invalidations
    FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_fx_invalidation();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE market_fx_invalidations IN ACCESS EXCLUSIVE MODE');
        if (DB::table('market_fx_invalidations')->exists()) {
            throw new \RuntimeException('FX invalidation history requires review before rollback.');
        }
        DB::unprepared('DROP TABLE market_fx_invalidations; DROP FUNCTION IF EXISTS p4_guard_fx_invalidation()');
    }
};
