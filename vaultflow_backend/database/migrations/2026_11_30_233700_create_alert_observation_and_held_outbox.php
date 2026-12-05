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
        Schema::create('alert_observation_receipts', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('observation_id');
            $table->uuid('rule_id');
            $table->unsignedBigInteger('rule_revision');
            $table->string('evidence_status', 8);
            $table->boolean('matches')->nullable();
            $table->boolean('held_requested');
            $table->timestampTz('recorded_at', 6);
            $table->primary(['user_id', 'observation_id'], 'alert_observation_pk');
        });
        DB::statement("ALTER TABLE alert_observation_receipts ADD CONSTRAINT alert_observation_shape CHECK (
            rule_revision >= 1 AND
            ((evidence_status = 'known' AND matches IS NOT NULL) OR
             (evidence_status IN ('unknown', 'stale', 'error') AND matches IS NULL)) AND
            (NOT held_requested OR (evidence_status = 'known' AND matches IS TRUE))
        )");

        Schema::create('alert_held_outbox', function (Blueprint $table): void {
            $table->uuid('event_id')->primary();
            $table->foreignId('user_id');
            $table->uuid('observation_id');
            $table->timestampTz('recorded_at', 6);
            $table->unique(['user_id', 'observation_id'], 'alert_held_outbox_observation_unique');
            $table->foreign(['user_id', 'observation_id'], 'alert_held_outbox_observation_fk')
                ->references(['user_id', 'observation_id'])->on('alert_observation_receipts')->restrictOnDelete();
        });

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_guard_alert_receipt_update() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Alert receipt is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER alert_observation_update_guard BEFORE UPDATE ON alert_observation_receipts
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_outbox_update_guard BEFORE UPDATE ON alert_held_outbox
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();

CREATE OR REPLACE FUNCTION p5_guard_held_alert_insert() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM alert_observation_receipts
        WHERE user_id = NEW.user_id AND observation_id = NEW.observation_id
        AND held_requested AND evidence_status = 'known' AND matches IS TRUE
    ) THEN
        RAISE EXCEPTION 'Held alert requires an explicit matching observation' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER alert_outbox_insert_guard BEFORE INSERT ON alert_held_outbox
FOR EACH ROW EXECUTE FUNCTION p5_guard_held_alert_insert();
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_held_outbox')->exists() || DB::table('alert_observation_receipts')->exists()) {
            throw new RuntimeException('Alert evidence retention requires review before rollback.');
        }
        Schema::dropIfExists('alert_held_outbox');
        Schema::dropIfExists('alert_observation_receipts');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_held_alert_insert()');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_alert_receipt_update()');
    }
};
