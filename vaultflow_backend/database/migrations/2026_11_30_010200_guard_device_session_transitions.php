<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('device_session_credentials as c')->join('device_sessions as s', 's.id', '=', 'c.session_id')->whereNotNull('s.revoked_at')->exists()) {
            throw new RuntimeException('Revoked device session has linked credentials.');
        }
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION guard_device_session_transition() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.generation <> 1 OR NEW.revoked_at IS NOT NULL THEN
            RAISE EXCEPTION 'Invalid initial device session state' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF ROW(NEW.id, NEW.user_id, NEW.device_label, NEW.issued_at, NEW.expires_at)
        IS DISTINCT FROM ROW(OLD.id, OLD.user_id, OLD.device_label, OLD.issued_at, OLD.expires_at) THEN
        RAISE EXCEPTION 'Immutable device session identity or deadline' USING ERRCODE = '23514';
    END IF;
    IF NEW.generation = OLD.generation AND NEW.revoked_at IS NOT DISTINCT FROM OLD.revoked_at THEN
        RETURN NEW;
    END IF;
    IF OLD.revoked_at IS NOT NULL OR EXISTS (SELECT 1 FROM device_session_credentials WHERE session_id = OLD.id) THEN
        RAISE EXCEPTION 'Device session cannot change with linked credentials or after revocation' USING ERRCODE = '23514';
    END IF;
    IF NOT ((NEW.generation = OLD.generation + 1 AND NEW.revoked_at IS NULL)
        OR (NEW.generation = OLD.generation AND NEW.revoked_at IS NOT NULL)) THEN
        RAISE EXCEPTION 'Invalid device session transition' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER device_session_transition_guard BEFORE INSERT OR UPDATE ON device_sessions
FOR EACH ROW EXECUTE FUNCTION guard_device_session_transition();

CREATE OR REPLACE FUNCTION guard_device_credential_transition() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    state device_sessions%ROWTYPE;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        IF NEW IS DISTINCT FROM OLD THEN
            RAISE EXCEPTION 'Device credential link is immutable' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' THEN
        -- A token deletion cascades here; a direct unlink of a still-valid bearer must not.
        IF EXISTS (SELECT 1 FROM personal_access_tokens WHERE id = OLD.token_id) THEN
            RAISE EXCEPTION 'Remove the credential, not only its binding' USING ERRCODE = '23514';
        END IF;
        RETURN OLD;
    END IF;
    SELECT * INTO state FROM device_sessions WHERE id = NEW.session_id FOR UPDATE;
    IF NOT FOUND OR state.revoked_at IS NOT NULL THEN
        RAISE EXCEPTION 'Cannot attach credential to inactive device session' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER device_credential_transition_guard BEFORE INSERT OR UPDATE OR DELETE ON device_session_credentials
FOR EACH ROW EXECUTE FUNCTION guard_device_credential_transition();
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
DROP TRIGGER device_credential_transition_guard ON device_session_credentials;
DROP FUNCTION guard_device_credential_transition();
DROP TRIGGER device_session_transition_guard ON device_sessions;
DROP FUNCTION guard_device_session_transition();
SQL);
    }
};
