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
        Schema::table('alert_held_outbox', function (Blueprint $table): void {
            $table->jsonb('consent_binding')->nullable();
        });
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_stamp_held_alert_origin() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    eligible jsonb;
BEGIN
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    NEW.origin_transaction := pg_current_xact_id()::text;
    NEW.recorded_at := clock_timestamp();
    -- Never accept a caller-supplied snapshot. Historical rows are not backfilled.
    NEW.consent_binding := '{}'::jsonb;
    IF current_setting('transaction_isolation') <> 'read committed' THEN
        RETURN NEW;
    END IF;
    -- Bound the persisted snapshot; excessive eligible cardinality fails closed
    -- for notification preparation, not for recording the financial observation.
    SELECT CASE WHEN count(*) > 256 THEN '{}'::jsonb
                ELSE coalesce(jsonb_object_agg(c.session_id::text,
                    jsonb_build_object('generation', c.generation,
                        'owner_revision', c.owner_revision,
                        'device_revision', c.device_revision)), '{}'::jsonb) END
    INTO eligible
    FROM (
        SELECT s.id AS session_id, s.generation, o.revision AS owner_revision,
               d.revision AS device_revision
        FROM device_sessions s
        CROSS JOIN LATERAL (
            SELECT revision, opted_in FROM alert_owner_notification_consents
            WHERE user_id = NEW.user_id ORDER BY revision DESC LIMIT 1
        ) o
        CROSS JOIN LATERAL (
            SELECT revision, opted_in FROM alert_device_notification_consents
            WHERE user_id = NEW.user_id AND session_id = s.id
            ORDER BY revision DESC LIMIT 1
        ) d
        WHERE s.user_id = NEW.user_id AND s.revoked_at IS NULL
          AND s.expires_at > NEW.recorded_at AND o.opted_in AND d.opted_in
        ORDER BY s.id LIMIT 257
    ) c;
    NEW.consent_binding := eligible;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION p5_guard_held_delivery_intent() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF current_setting('transaction_isolation') <> 'read committed' OR NOT EXISTS (
        SELECT 1 FROM alert_held_outbox e
        JOIN alert_incident_evaluations i ON i.user_id = e.user_id AND i.observation_id = e.observation_id
        JOIN device_sessions s ON s.id = NEW.session_id AND s.user_id = NEW.user_id
        JOIN alert_owner_notification_consents o ON o.user_id = NEW.user_id AND o.revision = NEW.owner_revision
        JOIN alert_device_notification_consents d ON d.user_id = NEW.user_id AND d.session_id = NEW.session_id AND d.revision = NEW.device_revision
        WHERE e.user_id = NEW.user_id AND e.event_id = NEW.event_id
          AND e.origin_transaction = pg_current_xact_id()::text AND i.transition = 'opened'
          AND s.generation = NEW.generation AND s.revoked_at IS NULL AND s.expires_at > clock_timestamp()
          AND o.opted_in AND d.opted_in
          AND e.consent_binding -> s.id::text = jsonb_build_object(
              'generation', NEW.generation, 'owner_revision', NEW.owner_revision,
              'device_revision', NEW.device_revision)
          AND NOT EXISTS (SELECT 1 FROM alert_owner_notification_consents n WHERE n.user_id = o.user_id AND n.revision > o.revision)
          AND NOT EXISTS (SELECT 1 FROM alert_device_notification_consents n WHERE n.user_id = d.user_id AND n.session_id = d.session_id AND n.revision > d.revision)
          AND NOT EXISTS (SELECT 1 FROM alert_incident_evaluations n WHERE n.user_id = i.user_id
              AND n.rule_id = i.rule_id AND n.rule_revision = i.rule_revision AND n.scope_digest = i.scope_digest AND n.transition = 'resolved')
    ) THEN
        RAISE EXCEPTION 'Held notification intent is not eligible for preparation' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_held_outbox')->exists() || DB::table('alert_held_delivery_intents')->exists()) {
            throw new RuntimeException('Held notification consent history requires review before rollback.');
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_stamp_held_alert_origin() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.origin_transaction := pg_current_xact_id()::text;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION p5_guard_held_delivery_intent() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF NOT EXISTS (
        SELECT 1 FROM alert_held_outbox e
        JOIN alert_incident_evaluations i ON i.user_id = e.user_id AND i.observation_id = e.observation_id
        JOIN device_sessions s ON s.id = NEW.session_id AND s.user_id = NEW.user_id
        JOIN alert_owner_notification_consents o ON o.user_id = NEW.user_id AND o.revision = NEW.owner_revision
        JOIN alert_device_notification_consents d ON d.user_id = NEW.user_id AND d.session_id = NEW.session_id AND d.revision = NEW.device_revision
        WHERE e.user_id = NEW.user_id AND e.event_id = NEW.event_id
          AND e.origin_transaction = pg_current_xact_id()::text AND i.transition = 'opened'
          AND s.generation = NEW.generation AND s.revoked_at IS NULL AND s.expires_at > clock_timestamp()
          AND o.opted_in AND d.opted_in AND o.recorded_at <= e.recorded_at AND d.recorded_at <= e.recorded_at
          AND NOT EXISTS (SELECT 1 FROM alert_owner_notification_consents n WHERE n.user_id = o.user_id AND n.revision > o.revision)
          AND NOT EXISTS (SELECT 1 FROM alert_device_notification_consents n WHERE n.user_id = d.user_id AND n.session_id = d.session_id AND n.revision > d.revision)
          AND NOT EXISTS (SELECT 1 FROM alert_incident_evaluations n WHERE n.user_id = i.user_id
              AND n.rule_id = i.rule_id AND n.rule_revision = i.rule_revision AND n.scope_digest = i.scope_digest AND n.transition = 'resolved')
    ) THEN
        RAISE EXCEPTION 'Held notification intent is not eligible for preparation' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
SQL);
        Schema::table('alert_held_outbox', function (Blueprint $table): void {
            $table->dropColumn('consent_binding');
        });
    }
};
