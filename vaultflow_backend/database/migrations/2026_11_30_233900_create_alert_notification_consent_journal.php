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
        Schema::create('alert_owner_notification_consents', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('revision');
            $table->boolean('opted_in');
            $table->timestampTz('recorded_at', 6);
            $table->primary(['user_id', 'revision'], 'alert_owner_consent_pk');
        });
        Schema::create('alert_device_notification_consents', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('session_id')->constrained('device_sessions')->restrictOnDelete();
            $table->unsignedBigInteger('revision');
            $table->boolean('opted_in');
            $table->timestampTz('recorded_at', 6);
            $table->primary(['user_id', 'session_id', 'revision'], 'alert_device_consent_pk');
        });
        DB::statement('ALTER TABLE alert_owner_notification_consents ADD CONSTRAINT alert_owner_consent_revision CHECK (revision >= 1)');
        DB::statement('ALTER TABLE alert_device_notification_consents ADD CONSTRAINT alert_device_consent_revision CHECK (revision >= 1)');
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_guard_alert_device_consent_owner() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM device_sessions WHERE id = NEW.session_id AND user_id = NEW.user_id) THEN
        RAISE EXCEPTION 'Alert device consent owner mismatch' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER alert_device_consent_insert_guard BEFORE INSERT ON alert_device_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_device_consent_owner();
CREATE TRIGGER alert_owner_consent_update_guard BEFORE UPDATE ON alert_owner_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_device_consent_update_guard BEFORE UPDATE ON alert_device_notification_consents
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_owner_notification_consents')->exists() || DB::table('alert_device_notification_consents')->exists()) {
            throw new RuntimeException('Notification consent retention requires review before rollback.');
        }
        Schema::dropIfExists('alert_device_notification_consents');
        Schema::dropIfExists('alert_owner_notification_consents');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_alert_device_consent_owner()');
    }
};
