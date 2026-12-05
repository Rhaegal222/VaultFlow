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
        Schema::create('capture_drafts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('created_at', 6);
        });
        Schema::create('capture_draft_revisions', function (Blueprint $table): void {
            $table->foreignUuid('draft_id')->constrained('capture_drafts')->cascadeOnDelete();
            $table->unsignedInteger('revision');
            $table->jsonb('fields');
            $table->char('payload_digest', 64);
            $table->timestampTz('consented_at', 6);
            $table->primary(['draft_id', 'revision']);
        });
        DB::statement("ALTER TABLE capture_draft_revisions ADD CONSTRAINT capture_draft_revision_shape CHECK (revision >= 1 AND jsonb_typeof(fields) = 'object' AND payload_digest ~ '^[0-9a-f]{64}$')");
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p5_guard_capture_draft_update() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION 'Capture draft identity and revisions are immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER capture_draft_identity_guard BEFORE UPDATE ON capture_drafts
FOR EACH ROW EXECUTE FUNCTION p5_guard_capture_draft_update();
CREATE TRIGGER capture_draft_revision_guard BEFORE UPDATE ON capture_draft_revisions
FOR EACH ROW EXECUTE FUNCTION p5_guard_capture_draft_update();
SQL);
    }

    public function down(): void
    {
        if (DB::table('capture_drafts')->exists()) {
            throw new RuntimeException('Capture draft retention requires review before rollback.');
        }
        Schema::dropIfExists('capture_draft_revisions');
        Schema::dropIfExists('capture_drafts');
        DB::statement('DROP FUNCTION IF EXISTS p5_guard_capture_draft_update()');
    }
};
