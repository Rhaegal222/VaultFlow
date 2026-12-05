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
        Schema::create('declared_opportunity_receipts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Opaque digests of the domain, opportunity identity and event identity;
            // no raw source identifiers, terms, evidence payload or amounts.
            $table->string('stream_digest', 64);
            $table->string('event_key_digest', 64);
            $table->string('event_digest', 64);
            $table->string('revision_digest', 64)->nullable();
            $table->integer('sequence');
            $table->string('state', 16);
            $table->timestampTz('effective_at', 6);
            $table->timestampTz('known_at', 6);
            $table->timestampTz('recorded_at', 6)->useCurrent();
            $table->timestampTz('available_until', 6)->nullable();
            $table->unique(['user_id', 'stream_digest', 'sequence'], 'p4_opportunity_sequence_uq');
            $table->unique(['user_id', 'stream_digest', 'event_key_digest'], 'p4_opportunity_event_uq');
            $table->unique(['user_id', 'stream_digest', 'revision_digest'], 'p4_opportunity_revision_uq');
        });
        DB::unprepared(<<<'SQL'
ALTER TABLE declared_opportunity_receipts ADD CONSTRAINT p4_opportunity_receipt_shape CHECK (
    stream_digest ~ '^[0-9a-f]{64}$' AND event_key_digest ~ '^[0-9a-f]{64}$'
    AND event_digest ~ '^[0-9a-f]{64}$' AND sequence BETWEEN 1 AND 256
    AND isfinite(effective_at) AND isfinite(known_at) AND isfinite(recorded_at)
    AND known_at <= recorded_at
    AND ((state = 'declared' AND revision_digest IS NOT NULL AND revision_digest ~ '^[0-9a-f]{64}$'
        AND available_until IS NOT NULL AND isfinite(available_until))
        OR (state = 'withdrawn' AND revision_digest IS NULL AND available_until IS NULL))
);
CREATE OR REPLACE FUNCTION p4_guard_opportunity_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    previous_row declared_opportunity_receipts%ROWTYPE;
BEGIN
    IF TG_OP = 'INSERT' THEN
        PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
        IF NOT FOUND THEN
            RAISE EXCEPTION 'Invalid opportunity receipt owner' USING ERRCODE = '23514';
        END IF;
        -- Database receipt time, independent of any caller-declared event timestamp.
        NEW.recorded_at := clock_timestamp();
        SELECT * INTO previous_row FROM declared_opportunity_receipts
          WHERE user_id = NEW.user_id AND stream_digest = NEW.stream_digest
          ORDER BY sequence DESC LIMIT 1;
        IF NOT FOUND THEN
            IF NEW.sequence <> 1 OR NEW.state <> 'declared' THEN
                RAISE EXCEPTION 'Invalid initial opportunity receipt' USING ERRCODE = '23514';
            END IF;
        ELSIF NEW.sequence <> previous_row.sequence + 1
            OR NEW.effective_at < previous_row.effective_at
            OR NEW.known_at < previous_row.known_at
            OR NEW.recorded_at < previous_row.recorded_at THEN
            RAISE EXCEPTION 'Invalid opportunity receipt chronology' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' THEN
        IF NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
            RETURN OLD;
        END IF;
    END IF;
    RAISE EXCEPTION 'Opportunity receipt history is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p4_opportunity_receipt_guard BEFORE INSERT OR UPDATE OR DELETE
    ON declared_opportunity_receipts FOR EACH ROW EXECUTE FUNCTION p4_guard_opportunity_receipt();
CREATE TRIGGER p4_opportunity_receipt_truncate_guard BEFORE TRUNCATE
    ON declared_opportunity_receipts FOR EACH STATEMENT EXECUTE FUNCTION p4_guard_opportunity_receipt();
SQL);
    }

    public function down(): void
    {
        DB::statement('LOCK TABLE declared_opportunity_receipts IN ACCESS EXCLUSIVE MODE');
        if (DB::table('declared_opportunity_receipts')->exists()) {
            throw new \RuntimeException('Opportunity receipt history requires review before rollback.');
        }
        Schema::dropIfExists('declared_opportunity_receipts');
        DB::statement('DROP FUNCTION IF EXISTS p4_guard_opportunity_receipt()');
    }
};
