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
        Schema::create('capture_draft_review_events', function (Blueprint $table): void {
            $table->uuid('draft_id');
            $table->unsignedInteger('revision');
            $table->string('kind', 16);
            $table->char('payload_digest', 64);
            $table->uuid('device_session_id');
            $table->unsignedBigInteger('device_generation');
            $table->timestampTz('recorded_at', 6);
            $table->primary(['draft_id', 'revision', 'kind'], 'capture_review_event_pk');
            $table->foreign(['draft_id', 'revision'], 'capture_review_revision_fk')
                ->references(['draft_id', 'revision'])->on('capture_draft_revisions')->cascadeOnDelete();
        });
        DB::statement("ALTER TABLE capture_draft_review_events ADD CONSTRAINT capture_review_event_shape CHECK (kind IN ('reviewed', 'consent_revoked') AND device_generation >= 1 AND payload_digest ~ '^[0-9a-f]{64}$')");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_guard_capture_review_update() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Capture review events are immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER capture_review_update_guard BEFORE UPDATE ON capture_draft_review_events
FOR EACH ROW EXECUTE FUNCTION p5_guard_capture_review_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('capture_draft_review_events')->exists()) {
            throw new RuntimeException('Capture review retention requires review before rollback.');
        }
        Schema::dropIfExists('capture_draft_review_events');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_capture_review_update()');
    }
};
