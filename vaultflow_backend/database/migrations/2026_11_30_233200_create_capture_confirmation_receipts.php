<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            LOCK TABLE ledger_postings IN ACCESS EXCLUSIVE MODE;
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM ledger_postings WHERE left(operation_key, 11) = 'capture.v1:') THEN
                    RAISE EXCEPTION 'Existing reserved capture key requires explicit review' USING ERRCODE = '23514';
                END IF;
            END;
            $$;

            ALTER TABLE ledger_postings
                ADD CONSTRAINT ledger_capture_posting_ref_unique UNIQUE (user_id, id, operation_key, payload_digest),
                ADD CONSTRAINT ledger_capture_reserved_shape CHECK (
                    left(operation_key, 11) <> 'capture.v1:' OR (
                        operation_key ~ '^capture[.]v1:[0-9a-f]{64}$'
                        AND provenance = 'manual_declared' AND kind IN ('deposit', 'withdrawal')
                        AND counter_asset_id IS NULL AND counter_delta_minor IS NULL
                        AND reconciliation_id IS NULL AND canonical_movement_id IS NULL AND source_kind IS NULL
                        AND salary_decision_id IS NULL AND reversal_of IS NULL
                    )
                );

            CREATE TABLE capture_confirmation_receipts (
                user_id bigint NOT NULL,
                draft_id uuid NOT NULL UNIQUE,
                revision integer NOT NULL CHECK (revision >= 1),
                review_kind varchar(16) NOT NULL CHECK (review_kind = 'reviewed'),
                draft_digest char(64) NOT NULL CHECK (draft_digest ~ '^[0-9a-f]{64}$'),
                candidate_digest varchar(64) NOT NULL CHECK (candidate_digest ~ '^[0-9a-f]{64}$'),
                operation_key varchar(75) NOT NULL CHECK (
                    operation_key = ('capture.v1:' || encode(sha256(convert_to(
                        '[1,"capture_posting_operation",' || user_id::text || ',"' || draft_id::text || '"]', 'UTF8'
                    )), 'hex'))
                ),
                journal_digest varchar(64) NOT NULL CHECK (journal_digest ~ '^[0-9a-f]{64}$'),
                posting_id uuid NOT NULL UNIQUE,
                confirmed_at timestamptz NOT NULL,
                contract_version smallint NOT NULL CHECK (contract_version = 1),
                confirmation_session_id uuid NOT NULL,
                confirmation_session_generation bigint NOT NULL CHECK (confirmation_session_generation >= 1),
                PRIMARY KEY (user_id, draft_id),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, draft_id)
                    REFERENCES capture_drafts (user_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (draft_id, revision, draft_digest)
                    REFERENCES capture_draft_revisions (draft_id, revision, payload_digest) ON DELETE RESTRICT,
                FOREIGN KEY (draft_id, revision, review_kind, draft_digest)
                    REFERENCES capture_draft_review_events (draft_id, revision, kind, payload_digest) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, posting_id, operation_key, journal_digest)
                    REFERENCES ledger_postings (user_id, id, operation_key, payload_digest) ON DELETE RESTRICT
            );

            CREATE OR REPLACE FUNCTION p3_require_capture_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF left(NEW.operation_key, 11) = 'capture.v1:' AND NOT EXISTS (
                    SELECT 1 FROM capture_confirmation_receipts r
                    WHERE r.user_id = NEW.user_id AND r.posting_id = NEW.id
                        AND r.operation_key = NEW.operation_key AND r.journal_digest = NEW.payload_digest
                ) THEN
                    RAISE EXCEPTION 'Reserved capture posting requires an exact receipt' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE CONSTRAINT TRIGGER ledger_capture_receipt_required AFTER INSERT ON ledger_postings
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION p3_require_capture_receipt();

            CREATE OR REPLACE FUNCTION p3_guard_capture_receipt_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Capture confirmation receipt is immutable' USING ERRCODE = '23514';
            END;
            $$;
            CREATE TRIGGER capture_receipt_immutable BEFORE UPDATE OR DELETE ON capture_confirmation_receipts
                FOR EACH ROW EXECUTE FUNCTION p3_guard_capture_receipt_mutation();
            CREATE TRIGGER capture_receipt_no_truncate BEFORE TRUNCATE ON capture_confirmation_receipts
                FOR EACH STATEMENT EXECUTE FUNCTION p3_guard_capture_receipt_mutation();
            SQL);
    }

    public function down(): void
    {
        // No destructive rollback or implicit retention decision.
        DB::unprepared(<<<'SQL'
            LOCK TABLE ledger_postings, capture_confirmation_receipts IN ACCESS EXCLUSIVE MODE;
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM capture_confirmation_receipts)
                    OR EXISTS (SELECT 1 FROM ledger_postings WHERE left(operation_key, 11) = 'capture.v1:') THEN
                    RAISE EXCEPTION 'Capture confirmation retention requires review before rollback' USING ERRCODE = '23514';
                END IF;
            END;
            $$;
            DROP TRIGGER ledger_capture_receipt_required ON ledger_postings;
            DROP TABLE capture_confirmation_receipts;
            ALTER TABLE ledger_postings
                DROP CONSTRAINT ledger_capture_reserved_shape,
                DROP CONSTRAINT ledger_capture_posting_ref_unique;
            DROP FUNCTION IF EXISTS p3_require_capture_receipt();
            DROP FUNCTION IF EXISTS p3_guard_capture_receipt_mutation();
            SQL);
    }
};
