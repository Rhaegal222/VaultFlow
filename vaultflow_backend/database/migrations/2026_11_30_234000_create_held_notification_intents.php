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
            // Previously committed events deliberately remain ineligible.
            $table->text('origin_transaction')->nullable();
            $table->unique(['user_id', 'event_id'], 'alert_outbox_owner_event_unique');
        });
        Schema::create('alert_held_delivery_intents', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id');
            $table->uuid('event_id');
            $table->foreignUuid('session_id')->constrained('device_sessions')->restrictOnDelete();
            $table->unsignedBigInteger('generation');
            $table->unsignedBigInteger('owner_revision');
            $table->unsignedBigInteger('device_revision');
            $table->timestampTz('recorded_at', 6);
            $table->unique(['user_id', 'event_id', 'session_id'], 'alert_intent_identity_unique');
            $table->foreign(['user_id', 'event_id'], 'alert_intent_event_fk')
                ->references(['user_id', 'event_id'])->on('alert_held_outbox')->restrictOnDelete();
            $table->foreign(['user_id', 'owner_revision'], 'alert_intent_owner_consent_fk')
                ->references(['user_id', 'revision'])->on('alert_owner_notification_consents')->restrictOnDelete();
            $table->foreign(['user_id', 'session_id', 'device_revision'], 'alert_intent_device_consent_fk')
                ->references(['user_id', 'session_id', 'revision'])->on('alert_device_notification_consents')->restrictOnDelete();
        });
        DB::statement('ALTER TABLE alert_held_delivery_intents ADD CONSTRAINT alert_intent_generation_shape CHECK (generation >= 1)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_stamp_held_alert_origin() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.origin_transaction := pg_current_xact_id()::text;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
CREATE TRIGGER alert_outbox_origin_stamp BEFORE INSERT ON alert_held_outbox
FOR EACH ROW EXECUTE FUNCTION p5_stamp_held_alert_origin();

CREATE OR REPLACE FUNCTION p5_guard_notification_consent_revision() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    previous bigint;
BEGIN
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF TG_TABLE_NAME = 'alert_owner_notification_consents' THEN
        SELECT max(revision) INTO previous FROM alert_owner_notification_consents WHERE user_id = NEW.user_id;
    ELSE
        SELECT max(revision) INTO previous FROM alert_device_notification_consents
        WHERE user_id = NEW.user_id AND session_id = NEW.session_id;
    END IF;
    IF NEW.revision <> coalesce(previous, 0) + 1 THEN
        RAISE EXCEPTION 'Invalid notification consent revision' USING ERRCODE = '23514';
    END IF;
    NEW.recorded_at := clock_timestamp();
    RETURN NEW;
END;
$$;
CREATE TRIGGER alert_owner_consent_revision_guard BEFORE INSERT ON alert_owner_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_notification_consent_revision();
CREATE TRIGGER alert_device_consent_revision_guard BEFORE INSERT ON alert_device_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_notification_consent_revision();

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
CREATE TRIGGER alert_intent_insert_guard BEFORE INSERT ON alert_held_delivery_intents
FOR EACH ROW EXECUTE FUNCTION p5_guard_held_delivery_intent();
CREATE TRIGGER alert_intent_update_guard BEFORE UPDATE ON alert_held_delivery_intents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();

-- Until retention is explicitly reviewed, deleting a newer consent or intent
-- must not resurrect an earlier grant or permit an old event to be rebound.
CREATE TRIGGER alert_intent_delete_guard BEFORE DELETE ON alert_held_delivery_intents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_owner_consent_delete_guard BEFORE DELETE ON alert_owner_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_device_consent_delete_guard BEFORE DELETE ON alert_device_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_held_delivery_intents')->exists()
            || DB::table('alert_owner_notification_consents')->exists()
            || DB::table('alert_device_notification_consents')->exists()
            || DB::table('alert_held_outbox')->exists()) {
            throw new RuntimeException('Held notification retention requires review before rollback.');
        }
        Schema::dropIfExists('alert_held_delivery_intents');
        DB::statement('DROP TRIGGER IF EXISTS alert_owner_consent_delete_guard ON alert_owner_notification_consents');
        DB::statement('DROP TRIGGER IF EXISTS alert_device_consent_delete_guard ON alert_device_notification_consents');
        DB::statement('DROP TRIGGER IF EXISTS alert_owner_consent_revision_guard ON alert_owner_notification_consents');
        DB::statement('DROP TRIGGER IF EXISTS alert_device_consent_revision_guard ON alert_device_notification_consents');
        DB::statement('DROP TRIGGER IF EXISTS alert_outbox_origin_stamp ON alert_held_outbox');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_held_delivery_intent()');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_notification_consent_revision()');
        DB::statement('DROP FUNCTION IF EXISTS p5_stamp_held_alert_origin()');
        Schema::table('alert_held_outbox', function (Blueprint $table): void {
            $table->dropUnique('alert_outbox_owner_event_unique');
            $table->dropColumn('origin_transaction');
        });
    }
};
