<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fx_evidence_revisions', fn (Blueprint $table) => $table->text('encrypted_binding')->nullable());
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM (
        SELECT version, state, known_at,
            row_number() OVER (PARTITION BY stream_id ORDER BY version) AS expected_version,
            lag(known_at) OVER (PARTITION BY stream_id ORDER BY version) AS previous_known_at
        FROM fx_evidence_revisions
    ) h WHERE version <> expected_version OR known_at < previous_known_at
        OR (version = 1 AND state = 'withdrawn'))
    THEN RAISE EXCEPTION 'Existing FX chronology requires review' USING ERRCODE = '23514'; END IF;
END;
$$;

CREATE OR REPLACE FUNCTION p2_guard_fx_history() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    owner_key bigint;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        RAISE EXCEPTION 'FX evidence is immutable' USING ERRCODE = '23514';
    END IF;
    IF TG_TABLE_NAME = 'fx_evidence_streams' THEN
        owner_key := OLD.user_id;
    ELSE
        SELECT user_id INTO owner_key FROM fx_evidence_streams WHERE id = OLD.stream_id;
    END IF;
    IF owner_key IS NULL OR NOT EXISTS (SELECT 1 FROM users WHERE id = owner_key) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'FX evidence cannot be deleted while owner exists' USING ERRCODE = '23514';
END;
$$;

CREATE OR REPLACE FUNCTION p2_guard_fx_revision_insert() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    owner_key bigint;
    prior record;
BEGIN
    SELECT user_id INTO owner_key FROM fx_evidence_streams WHERE id = NEW.stream_id;
    IF owner_key IS NULL THEN RAISE EXCEPTION 'Invalid FX stream' USING ERRCODE = '23514'; END IF;
    PERFORM 1 FROM users WHERE id = owner_key FOR UPDATE;
    SELECT version, known_at INTO prior FROM fx_evidence_revisions WHERE stream_id = NEW.stream_id ORDER BY version DESC LIMIT 1;
    IF NEW.version <> COALESCE(prior.version, 0) + 1
       OR (prior.known_at IS NOT NULL AND NEW.known_at < prior.known_at)
       OR (NEW.version = 1 AND NEW.state = 'withdrawn')
       OR NEW.encrypted_binding IS NULL OR length(NEW.encrypted_binding) = 0
       OR length(NEW.encrypted_reason) = 0 OR NEW.payload_digest !~ '^[0-9a-f]{64}$'
    THEN RAISE EXCEPTION 'Invalid FX revision evidence or chronology' USING ERRCODE = '23514'; END IF;
    RETURN NEW;
END;
$$;

CREATE TRIGGER p2_fx_stream_history_guard BEFORE UPDATE OR DELETE ON fx_evidence_streams
    FOR EACH ROW EXECUTE FUNCTION p2_guard_fx_history();
CREATE TRIGGER p2_fx_revision_history_guard BEFORE UPDATE OR DELETE ON fx_evidence_revisions
    FOR EACH ROW EXECUTE FUNCTION p2_guard_fx_history();
CREATE TRIGGER p2_fx_revision_insert_guard BEFORE INSERT ON fx_evidence_revisions
    FOR EACH ROW EXECUTE FUNCTION p2_guard_fx_revision_insert();
SQL);
    }

    public function down(): void
    {
        if (DB::table('fx_evidence_revisions')->whereNotNull('encrypted_binding')->exists()) {
            throw new \RuntimeException('FX revision binding evidence requires review before rollback.');
        }
        DB::statement('DROP TRIGGER IF EXISTS p2_fx_stream_history_guard ON fx_evidence_streams');
        DB::statement('DROP TRIGGER IF EXISTS p2_fx_revision_history_guard ON fx_evidence_revisions');
        DB::statement('DROP TRIGGER IF EXISTS p2_fx_revision_insert_guard ON fx_evidence_revisions');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_fx_history()');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_fx_revision_insert()');
        Schema::table('fx_evidence_revisions', fn (Blueprint $table) => $table->dropColumn('encrypted_binding'));
    }
};
