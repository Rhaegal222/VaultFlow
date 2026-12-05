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
        Schema::create('alert_rule_version_keys', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('rule_id');
            $table->unsignedBigInteger('rule_revision');
            $table->char('definition_digest', 64);
            $table->primary(['user_id', 'rule_id', 'rule_revision'], 'alert_rule_version_pk');
        });
        DB::statement("ALTER TABLE alert_rule_version_keys ADD CONSTRAINT alert_rule_version_shape CHECK (rule_revision >= 1 AND definition_digest ~ '^[0-9a-f]{64}$')");

        Schema::create('alert_incident_evaluations', function (Blueprint $table): void {
            $table->foreignId('user_id');
            $table->uuid('observation_id');
            $table->uuid('rule_id');
            $table->unsignedBigInteger('rule_revision');
            $table->char('scope_digest', 64);
            $table->string('transition', 32);
            $table->boolean('prepare_requested');
            $table->primary(['user_id', 'observation_id'], 'alert_incident_eval_pk');
            $table->foreign(['user_id', 'observation_id'], 'alert_incident_receipt_fk')
                ->references(['user_id', 'observation_id'])->on('alert_observation_receipts')->restrictOnDelete();
            $table->foreign(['user_id', 'rule_id', 'rule_revision'], 'alert_incident_version_fk')
                ->references(['user_id', 'rule_id', 'rule_revision'])->on('alert_rule_version_keys')->restrictOnDelete();
            $table->index(['user_id', 'rule_id', 'rule_revision', 'scope_digest'], 'alert_incident_scope_idx');
        });
        DB::statement("ALTER TABLE alert_incident_evaluations ADD CONSTRAINT alert_incident_shape CHECK (
            scope_digest ~ '^[0-9a-f]{64}$' AND transition IN
            ('opened', 'still_open', 'resolved', 'no_open_incident', 'unqualified', 'reopen_requires_review', 'already_resolved')
        )");
        DB::statement("CREATE UNIQUE INDEX alert_incident_open_once ON alert_incident_evaluations (user_id, rule_id, rule_revision, scope_digest) WHERE transition = 'opened'");
        DB::statement("CREATE UNIQUE INDEX alert_incident_resolve_once ON alert_incident_evaluations (user_id, rule_id, rule_revision, scope_digest) WHERE transition = 'resolved'");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_guard_alert_incident_insert() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    receipt alert_observation_receipts%ROWTYPE;
    opened boolean;
    resolved boolean;
    expected text;
BEGIN
    SELECT * INTO receipt FROM alert_observation_receipts
    WHERE user_id = NEW.user_id AND observation_id = NEW.observation_id;
    IF NOT FOUND OR receipt.rule_id <> NEW.rule_id OR receipt.rule_revision <> NEW.rule_revision THEN
        RAISE EXCEPTION 'Alert incident receipt identity mismatch' USING ERRCODE = '23514';
    END IF;
    -- Serialize even direct inserts through the same owner boundary.
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    SELECT EXISTS (SELECT 1 FROM alert_incident_evaluations
        WHERE user_id = NEW.user_id AND rule_id = NEW.rule_id AND rule_revision = NEW.rule_revision
          AND scope_digest = NEW.scope_digest AND transition = 'opened'),
        EXISTS (SELECT 1 FROM alert_incident_evaluations
        WHERE user_id = NEW.user_id AND rule_id = NEW.rule_id AND rule_revision = NEW.rule_revision
          AND scope_digest = NEW.scope_digest AND transition = 'resolved')
        INTO opened, resolved;
    expected := CASE
        WHEN receipt.evidence_status <> 'known' THEN 'unqualified'
        WHEN receipt.matches AND resolved THEN 'reopen_requires_review'
        WHEN receipt.matches AND opened THEN 'still_open'
        WHEN receipt.matches THEN 'opened'
        WHEN resolved THEN 'already_resolved'
        WHEN opened THEN 'resolved'
        ELSE 'no_open_incident'
    END;
    IF NEW.transition <> expected OR receipt.held_requested <> (NEW.prepare_requested AND expected = 'opened') THEN
        RAISE EXCEPTION 'Invalid alert incident transition' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER alert_incident_insert_guard BEFORE INSERT ON alert_incident_evaluations
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_incident_insert();
CREATE TRIGGER alert_incident_update_guard BEFORE UPDATE ON alert_incident_evaluations
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
CREATE TRIGGER alert_rule_version_update_guard BEFORE UPDATE ON alert_rule_version_keys
FOR EACH ROW EXECUTE FUNCTION p5_guard_alert_receipt_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('alert_incident_evaluations')->exists() || DB::table('alert_rule_version_keys')->exists()) {
            throw new RuntimeException('Alert evidence retention requires review before rollback.');
        }
        Schema::dropIfExists('alert_incident_evaluations');
        Schema::dropIfExists('alert_rule_version_keys');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_alert_incident_insert()');
    }
};
