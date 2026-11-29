<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_classification_revisions (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                posting_id uuid NOT NULL,
                version integer NOT NULL CHECK (version > 0),
                decision_kind varchar(20) NOT NULL CHECK (decision_kind IN ('manual', 'ai_draft', 'accepted_ai')),
                economic_kind varchar(20) NOT NULL CHECK (economic_kind IN ('income', 'expense', 'unclassified')),
                proposal_id uuid,
                operation_key varchar(128) NOT NULL CHECK (length(operation_key) > 0),
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                encrypted_reason text NOT NULL,
                evidence_digest varchar(64) CHECK (evidence_digest ~ '^[a-f0-9]{64}
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, id),
                UNIQUE (user_id, posting_id, version),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, posting_id) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, proposal_id) REFERENCES ledger_classification_revisions (user_id, id) ON DELETE RESTRICT,
                CHECK ((decision_kind = 'accepted_ai') = (proposal_id IS NOT NULL))
            );
            CREATE OR REPLACE FUNCTION ledger_validate_classification_revision() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE p ledger_postings%ROWTYPE;
                latest integer;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO p FROM ledger_postings WHERE id = NEW.posting_id AND user_id = NEW.user_id;
                IF NOT FOUND OR NOT (
                    (p.provenance = 'manual_declared' AND p.kind IN ('deposit', 'withdrawal') AND NEW.evidence_digest IS NULL)
                    OR (p.provenance = 'p2_standalone' AND p.kind = 'withdrawal'
                        AND p.source_kind IN ('card_payment', 'tax') AND NEW.economic_kind IN ('expense', 'unclassified')
                        AND NEW.evidence_digest IS NOT NULL AND NEW.evidence_digest = p.payload_digest
                        AND EXISTS (SELECT 1 FROM ledger_posting_sources s WHERE s.posting_id = p.id
                            AND s.user_id = p.user_id AND s.source_row_id = p.canonical_movement_id
                            AND s.canonical_row_id = p.canonical_movement_id)
                        AND NOT EXISTS (SELECT 1 FROM ledger_invalidated_sources x WHERE x.posting_id = p.id))
                    )
                    OR EXISTS (SELECT 1 FROM ledger_postings x WHERE x.reversal_of = p.id)
                    OR EXISTS (SELECT 1 FROM ledger_period_closures c WHERE c.user_id = p.user_id AND c.asset_id = p.asset_id
                        AND p.booked_on < (c.month_start + interval '1 month')::date)
                    OR (NEW.economic_kind = 'income' AND p.delta_minor <= 0)
                    OR (NEW.economic_kind = 'expense' AND p.delta_minor >= 0) THEN
                    RAISE EXCEPTION 'Invalid economic classification target' USING ERRCODE = '23514';
                END IF;
                SELECT COALESCE(max(version), 0) INTO latest FROM ledger_classification_revisions
                    WHERE user_id = NEW.user_id AND posting_id = NEW.posting_id;
                IF NEW.version::bigint <> latest::bigint + 1 THEN
                    RAISE EXCEPTION 'Stale classification revision' USING ERRCODE = '23514';
                END IF;
                IF NEW.decision_kind = 'accepted_ai' AND (
                    EXISTS (SELECT 1 FROM ledger_classification_revisions r WHERE r.user_id = NEW.user_id
                        AND r.posting_id = NEW.posting_id AND r.decision_kind = 'manual')
                    OR NOT EXISTS (SELECT 1 FROM ledger_classification_revisions r WHERE r.id = NEW.proposal_id
                        AND r.user_id = NEW.user_id AND r.posting_id = NEW.posting_id AND r.version = latest
                        AND r.decision_kind = 'ai_draft' AND r.economic_kind = NEW.economic_kind)
                ) THEN
                    RAISE EXCEPTION 'AI acceptance conflicts with manual decision or current proposal' USING ERRCODE = '23514';
                END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER ledger_classification_revision_guard BEFORE INSERT ON ledger_classification_revisions
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_classification_revision();
            CREATE TRIGGER ledger_classification_revision_immutable BEFORE UPDATE OR DELETE ON ledger_classification_revisions
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_classification_revisions')->exists()) {
            throw new \RuntimeException('Refusing to remove populated classification history.');
        }
        DB::unprepared('DROP TABLE ledger_classification_revisions; DROP FUNCTION ledger_validate_classification_revision();');
    }
};
),
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, id),
                UNIQUE (user_id, posting_id, version),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, posting_id) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, proposal_id) REFERENCES ledger_classification_revisions (user_id, id) ON DELETE RESTRICT,
                CHECK ((decision_kind = 'accepted_ai') = (proposal_id IS NOT NULL))
            );
            CREATE OR REPLACE FUNCTION ledger_validate_classification_revision() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE p ledger_postings%ROWTYPE;
                latest integer;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO p FROM ledger_postings WHERE id = NEW.posting_id AND user_id = NEW.user_id;
                IF NOT FOUND OR p.provenance <> 'manual_declared' OR p.kind NOT IN ('deposit', 'withdrawal')
                    OR EXISTS (SELECT 1 FROM ledger_postings x WHERE x.reversal_of = p.id)
                    OR EXISTS (SELECT 1 FROM ledger_period_closures c WHERE c.user_id = p.user_id AND c.asset_id = p.asset_id
                        AND p.booked_on < (c.month_start + interval '1 month')::date)
                    OR (NEW.economic_kind = 'income' AND p.delta_minor <= 0)
                    OR (NEW.economic_kind = 'expense' AND p.delta_minor >= 0) THEN
                    RAISE EXCEPTION 'Invalid economic classification target' USING ERRCODE = '23514';
                END IF;
                SELECT COALESCE(max(version), 0) INTO latest FROM ledger_classification_revisions
                    WHERE user_id = NEW.user_id AND posting_id = NEW.posting_id;
                IF NEW.version::bigint <> latest::bigint + 1 THEN
                    RAISE EXCEPTION 'Stale classification revision' USING ERRCODE = '23514';
                END IF;
                IF NEW.decision_kind = 'accepted_ai' AND (
                    EXISTS (SELECT 1 FROM ledger_classification_revisions r WHERE r.user_id = NEW.user_id
                        AND r.posting_id = NEW.posting_id AND r.decision_kind = 'manual')
                    OR NOT EXISTS (SELECT 1 FROM ledger_classification_revisions r WHERE r.id = NEW.proposal_id
                        AND r.user_id = NEW.user_id AND r.posting_id = NEW.posting_id AND r.version = latest
                        AND r.decision_kind = 'ai_draft' AND r.economic_kind = NEW.economic_kind)
                ) THEN
                    RAISE EXCEPTION 'AI acceptance conflicts with manual decision or current proposal' USING ERRCODE = '23514';
                END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER ledger_classification_revision_guard BEFORE INSERT ON ledger_classification_revisions
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_classification_revision();
            CREATE TRIGGER ledger_classification_revision_immutable BEFORE UPDATE OR DELETE ON ledger_classification_revisions
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_classification_revisions')->exists()) {
            throw new \RuntimeException('Refusing to remove populated classification history.');
        }
        DB::unprepared('DROP TABLE ledger_classification_revisions; DROP FUNCTION ledger_validate_classification_revision();');
    }
};
