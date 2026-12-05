<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE capture_drafts
                ADD CONSTRAINT capture_draft_owner_ref_unique UNIQUE (user_id, id);
            ALTER TABLE capture_draft_revisions
                ADD CONSTRAINT capture_draft_revision_digest_ref_unique UNIQUE (draft_id, revision, payload_digest);
            ALTER TABLE capture_draft_review_events
                ADD CONSTRAINT capture_review_digest_ref_unique UNIQUE (draft_id, revision, kind, payload_digest),
                ADD CONSTRAINT capture_review_exact_revision_fk
                    FOREIGN KEY (draft_id, revision, payload_digest)
                    REFERENCES capture_draft_revisions (draft_id, revision, payload_digest)
                    ON DELETE CASCADE;
            SQL);
    }

    public function down(): void
    {
        // No CASCADE DDL: an installed receipt dependency must prevent rollback.
        DB::unprepared(<<<'SQL'
            ALTER TABLE capture_draft_review_events
                DROP CONSTRAINT capture_review_exact_revision_fk,
                DROP CONSTRAINT capture_review_digest_ref_unique;
            ALTER TABLE capture_draft_revisions
                DROP CONSTRAINT capture_draft_revision_digest_ref_unique;
            ALTER TABLE capture_drafts
                DROP CONSTRAINT capture_draft_owner_ref_unique;
            SQL);
    }
};
