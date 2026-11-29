<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_period_verifications (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL REFERENCES users (id) ON DELETE RESTRICT,
                closure_id uuid NOT NULL UNIQUE REFERENCES ledger_period_closures (id) ON DELETE RESTRICT,
                import_id uuid NOT NULL REFERENCES statement_imports (id) ON DELETE RESTRICT,
                extraction_id uuid NOT NULL REFERENCES document_extractions (id) ON DELETE RESTRICT,
                review_id uuid NOT NULL REFERENCES document_reviews (id) ON DELETE RESTRICT,
                observation_id uuid NOT NULL REFERENCES statement_balance_observations (id) ON DELETE RESTRICT,
                operation_key varchar(128) NOT NULL CHECK (length(operation_key) > 0),
                command_digest varchar(64) NOT NULL CHECK (command_digest ~ '^[a-f0-9]{64}$'),
                evidence_digest varchar(64) NOT NULL CHECK (evidence_digest ~ '^[a-f0-9]{64}$'),
                evidence_manifest jsonb NOT NULL CHECK (jsonb_typeof(evidence_manifest) = 'object'),
                encrypted_reason text NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, operation_key)
            );

            CREATE OR REPLACE FUNCTION ledger_validate_period_verification() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE c ledger_period_closures%ROWTYPE;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO c FROM ledger_period_closures WHERE id = NEW.closure_id AND user_id = NEW.user_id;
                IF NOT FOUND OR NOT EXISTS (
                    SELECT 1 FROM statement_imports i
                    JOIN financial_documents d ON d.id = i.financial_document_id
                    JOIN document_extractions e ON e.id = i.document_extraction_id
                    JOIN document_reviews v ON v.document_extraction_id = e.id
                    JOIN statement_balance_observations b ON b.statement_import_id = i.id
                    WHERE i.id = NEW.import_id AND i.user_id = c.user_id AND d.user_id = c.user_id
                        AND i.asset_id = c.asset_id AND i.status = 'staged'
                        AND i.period_start = c.month_start AND i.period_end = (c.month_start + interval '1 month - 1 day')::date
                        AND i.currency = c.currency AND i.currency_scale = c.currency_scale
                        AND e.id = NEW.extraction_id AND e.financial_document_id = d.id AND e.revision = d.revision
                        AND d.status = 'validated' AND d.validation_status = 'validated'
                        AND v.id = NEW.review_id AND v.decision = 'confirm'
                        AND b.id = NEW.observation_id AND b.document_extraction_id = e.id AND b.document_review_id = v.id
                        AND b.closing_minor = c.closing_minor AND i.row_count = c.entry_count
                ) OR (SELECT count(*) FROM statement_import_rows WHERE statement_import_id = NEW.import_id) <> c.entry_count
                OR EXISTS (
                    SELECT 1 FROM statement_import_rows r WHERE r.statement_import_id = NEW.import_id
                    AND NOT EXISTS (
                        SELECT 1 FROM ledger_posting_sources s
                        JOIN ledger_entries le ON le.posting_id = s.posting_id
                        JOIN ledger_postings p ON p.id = le.posting_id
                        WHERE s.source_row_id = r.id AND s.canonical_row_id = r.id AND s.user_id = c.user_id
                            AND s.extraction_id = NEW.extraction_id AND le.user_id = c.user_id AND le.asset_id = c.asset_id
                            AND le.booked_on = r.booking_date AND le.delta_minor = r.amount_minor
                            AND le.currency = c.currency AND le.currency_scale = c.currency_scale
                            AND p.provenance IN ('p2_reconciled', 'p2_standalone')
                            AND NOT EXISTS (SELECT 1 FROM ledger_postings x WHERE x.reversal_of = p.id)
                            AND NOT EXISTS (SELECT 1 FROM ledger_invalidated_sources x WHERE x.posting_id = p.id)
                            AND NOT EXISTS (SELECT 1 FROM staged_transfer_reversals x WHERE x.reconciliation_id = p.reconciliation_id)
                    )
                ) THEN
                    RAISE EXCEPTION 'Invalid period verification evidence' USING ERRCODE = '23514';
                END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER ledger_period_verification_guard BEFORE INSERT ON ledger_period_verifications
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_period_verification();
            CREATE TRIGGER ledger_period_verification_immutable BEFORE UPDATE OR DELETE ON ledger_period_verifications
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_period_verifications')->exists()) {
            throw new \RuntimeException('Refusing to remove populated period verifications.');
        }
        DB::unprepared('DROP TABLE ledger_period_verifications; DROP FUNCTION ledger_validate_period_verification();');
    }
};
