<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_accounts (
                user_id bigint NOT NULL,
                asset_id uuid NOT NULL,
                currency varchar(3) NOT NULL CHECK (currency ~ '^[A-Z]{3}$'),
                currency_scale smallint NOT NULL CHECK (currency_scale BETWEEN 0 AND 18),
                PRIMARY KEY (user_id, asset_id),
                UNIQUE (user_id, asset_id, currency, currency_scale),
                FOREIGN KEY (user_id, asset_id) REFERENCES assets (user_id, id) ON DELETE RESTRICT
            );

            CREATE TABLE ledger_postings (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                operation_key varchar(128) NOT NULL CHECK (length(operation_key) > 0),
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                kind varchar(16) NOT NULL,
                currency varchar(3) NOT NULL,
                currency_scale smallint NOT NULL,
                asset_id uuid NOT NULL,
                delta_minor bigint NOT NULL CHECK (delta_minor >= -9223372036854775807),
                counter_asset_id uuid,
                counter_delta_minor bigint CHECK (counter_delta_minor >= -9223372036854775807),
                booked_on date NOT NULL,
                counter_booked_on date,
                CHECK (counter_booked_on IS NULL OR (provenance = 'p2_reconciled' AND kind = 'transfer'
                    AND counter_asset_id IS NOT NULL AND counter_booked_on > booked_on)),
                effective_on date NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                provenance varchar(32) NOT NULL CHECK (provenance IN ('manual_declared', 'p2_reconciled', 'p2_standalone', 'p2_correction')),
                contract_version smallint NOT NULL CHECK (contract_version = 1),
                reconciliation_id uuid UNIQUE REFERENCES staged_transfer_reconciliations (id) ON DELETE RESTRICT,
                canonical_movement_id uuid UNIQUE REFERENCES statement_import_rows (id) ON DELETE RESTRICT,
                source_kind varchar(32),
                salary_decision_id uuid REFERENCES salary_receipt_decisions (id) ON DELETE RESTRICT,
                CHECK ((source_kind IS NOT DISTINCT FROM 'salary_receipt') = (salary_decision_id IS NOT NULL)),
                CHECK ((provenance = 'p2_reconciled' AND kind = 'transfer' AND reconciliation_id IS NOT NULL
                        AND canonical_movement_id IS NULL AND source_kind IS NULL)
                    OR (provenance = 'p2_standalone' AND reconciliation_id IS NULL AND canonical_movement_id IS NOT NULL
                        AND source_kind IS NOT NULL AND ((source_kind IN ('card_payment', 'tax') AND kind = 'withdrawal')
                            OR (source_kind IN ('refund', 'salary_receipt') AND kind = 'deposit')))
                    OR (provenance = 'p2_correction' AND kind = 'reversal' AND reconciliation_id IS NULL AND canonical_movement_id IS NULL AND source_kind IS NULL)
                    OR (provenance = 'manual_declared' AND reconciliation_id IS NULL AND canonical_movement_id IS NULL AND source_kind IS NULL)),
                reversal_of uuid,
                encrypted_reason text,
                counter_effective_on date,
                correction_basis varchar(32),
                correction_source_id uuid REFERENCES statement_import_rows (id) ON DELETE RESTRICT,
                correction_reversal_id uuid REFERENCES staged_transfer_reversals (id) ON DELETE RESTRICT,
                correction_document_revision bigint,
                CHECK (counter_effective_on IS NULL OR (provenance = 'p2_correction' AND counter_asset_id IS NOT NULL
                    AND counter_effective_on > effective_on AND counter_effective_on <= booked_on)),
                CHECK ((provenance = 'p2_correction' AND correction_basis IS NOT NULL AND
                    ((correction_basis = 'source_invalidated' AND correction_source_id IS NOT NULL
                        AND correction_document_revision IS NOT NULL AND correction_reversal_id IS NULL)
                    OR (correction_basis = 'transfer_reversed' AND correction_reversal_id IS NOT NULL
                        AND correction_source_id IS NULL AND correction_document_revision IS NULL)))
                    OR (provenance <> 'p2_correction' AND correction_basis IS NULL AND correction_source_id IS NULL
                        AND correction_reversal_id IS NULL AND correction_document_revision IS NULL)),
                UNIQUE (user_id, id),
                UNIQUE (user_id, operation_key),
                UNIQUE (user_id, reversal_of),
                FOREIGN KEY (user_id, reversal_of) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                CHECK ((kind = 'reversal' AND reversal_of IS NOT NULL AND encrypted_reason IS NOT NULL)
                    OR (kind <> 'reversal' AND reversal_of IS NULL AND encrypted_reason IS NULL)),
                FOREIGN KEY (user_id, asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, counter_asset_id, currency, currency_scale)
                    REFERENCES ledger_accounts (user_id, asset_id, currency, currency_scale) ON DELETE RESTRICT,
                CHECK (booked_on >= effective_on AND (kind = 'reversal' OR booked_on = effective_on)),
                CHECK (
                    (kind = 'reversal' AND ((counter_asset_id IS NULL AND counter_delta_minor IS NULL)
                        OR (counter_asset_id IS NOT NULL AND counter_delta_minor IS NOT NULL
                            AND asset_id <> counter_asset_id AND delta_minor::numeric + counter_delta_minor::numeric = 0)))
                    OR
                    (kind = 'transfer' AND counter_asset_id IS NOT NULL AND counter_delta_minor IS NOT NULL
                        AND asset_id <> counter_asset_id AND delta_minor < 0 AND counter_delta_minor > 0
                        AND delta_minor::numeric + counter_delta_minor::numeric = 0)
                    OR
                    (counter_asset_id IS NULL AND counter_delta_minor IS NULL AND
                        (kind IN ('opening', 'set') OR (kind = 'deposit' AND delta_minor > 0)
                            OR (kind = 'withdrawal' AND delta_minor < 0)))
                )
            );

            CREATE TABLE ledger_posting_sources (
                source_row_id uuid PRIMARY KEY REFERENCES statement_import_rows (id) ON DELETE RESTRICT,
                user_id bigint NOT NULL,
                posting_id uuid NOT NULL,
                canonical_row_id uuid NOT NULL REFERENCES statement_import_rows (id) ON DELETE RESTRICT,
                extraction_id uuid NOT NULL REFERENCES document_extractions (id) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, posting_id) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT
            );
            CREATE INDEX ledger_sources_owner ON ledger_posting_sources (user_id, posting_id);

            CREATE OR REPLACE VIEW ledger_invalidated_sources AS
                SELECT s.user_id, s.posting_id, s.source_row_id, d.revision AS observed_revision
                FROM ledger_posting_sources s
                JOIN statement_import_rows r ON r.id = s.source_row_id
                JOIN statement_imports i ON i.id = r.statement_import_id
                JOIN financial_documents d ON d.id = i.financial_document_id
                JOIN document_extractions e ON e.id = s.extraction_id
                WHERE d.user_id = s.user_id AND i.user_id = s.user_id AND
                    (d.revision IS DISTINCT FROM e.revision OR d.status IS DISTINCT FROM 'validated'
                        OR d.validation_status IS DISTINCT FROM 'validated'
                        OR NOT EXISTS (SELECT 1 FROM document_reviews v WHERE v.document_extraction_id = e.id AND v.decision = 'confirm'));

            CREATE OR REPLACE FUNCTION ledger_validate_p2_source() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM ledger_postings p
                    LEFT JOIN staged_transfer_reconciliations t ON t.id = p.reconciliation_id AND t.user_id = p.user_id
                    JOIN statement_import_rows r ON r.id = NEW.source_row_id
                    JOIN statement_imports i ON i.id = r.statement_import_id
                    JOIN statement_import_rows c ON c.id = NEW.canonical_row_id
                    JOIN statement_imports ci ON ci.id = c.statement_import_id
                    WHERE p.id = NEW.posting_id AND p.user_id = NEW.user_id
                        AND i.user_id = NEW.user_id AND ci.user_id = NEW.user_id
                        AND i.document_extraction_id = NEW.extraction_id
                        AND ((p.provenance = 'p2_reconciled' AND c.id IN (t.outflow_row_id, t.inflow_row_id))
                            OR (p.provenance = 'p2_standalone' AND c.id = p.canonical_movement_id))
                        AND i.asset_id = ci.asset_id AND r.amount_minor = c.amount_minor
                        AND r.booking_date = c.booking_date AND i.currency = ci.currency AND i.currency_scale = ci.currency_scale
                        AND (r.id = c.id OR EXISTS (
                            WITH RECURSIVE lineage(row_id, visited, depth) AS (
                                SELECT r.id, ARRAY[r.id]::uuid[], 0
                                UNION ALL
                                SELECT edge.target_row_id, array_append(w.visited, edge.target_row_id), w.depth + 1
                                FROM lineage w
                                JOIN statement_overlap_lineage edge ON edge.source_row_id = w.row_id
                                JOIN statement_overlap_reviews rev ON rev.id = edge.review_id
                                    AND rev.statement_import_id = edge.statement_import_id
                                    AND rev.lineage_recorded_at IS NOT NULL
                                JOIN statement_import_rows parent_row ON parent_row.id = edge.target_row_id
                                JOIN statement_imports parent_import ON parent_import.id = parent_row.statement_import_id
                                JOIN financial_documents parent_doc ON parent_doc.id = parent_import.financial_document_id
                                JOIN document_extractions parent_extraction ON parent_extraction.id = parent_import.document_extraction_id
                                WHERE w.row_id <> c.id AND w.depth < 9999
                                    AND NOT (edge.target_row_id = ANY(w.visited))
                                    AND parent_import.user_id = NEW.user_id AND parent_doc.user_id = NEW.user_id
                                    AND parent_import.asset_id = ci.asset_id
                                    AND parent_import.currency = ci.currency AND parent_import.currency_scale = ci.currency_scale
                                    AND parent_row.booking_date = c.booking_date AND parent_row.amount_minor = c.amount_minor
                                    AND parent_extraction.financial_document_id = parent_doc.id
                                    AND parent_extraction.revision = parent_doc.revision
                                    AND parent_doc.status = 'validated' AND parent_doc.validation_status = 'validated'
                                    AND EXISTS (SELECT 1 FROM document_reviews rv
                                        WHERE rv.document_extraction_id = parent_extraction.id AND rv.decision = 'confirm')
                            )
                            SELECT 1 FROM lineage w WHERE w.row_id = c.id
                                AND NOT EXISTS (SELECT 1 FROM statement_overlap_lineage next_edge
                                    WHERE next_edge.source_row_id = c.id AND next_edge.target_row_id IS NOT NULL)
                        ))
                ) THEN
                    RAISE EXCEPTION 'Invalid ledger source relationship' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_validate_p2_transfer() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.provenance = 'p2_reconciled' AND NOT EXISTS (
                    SELECT 1 FROM staged_transfer_reconciliations t
                    JOIN statement_import_rows o ON o.id = t.outflow_row_id
                    JOIN statement_imports oi ON oi.id = o.statement_import_id
                    JOIN statement_import_rows i ON i.id = t.inflow_row_id
                    JOIN statement_imports ii ON ii.id = i.statement_import_id
                    WHERE t.id = NEW.reconciliation_id AND t.user_id = NEW.user_id
                        AND oi.user_id = NEW.user_id AND ii.user_id = NEW.user_id
                        AND t.decision_kind IN ('exact', 'reviewed_exact') AND t.residual_minor = 0
                        AND oi.asset_id = NEW.asset_id AND ii.asset_id = NEW.counter_asset_id
                        AND o.amount_minor = NEW.delta_minor AND i.amount_minor = NEW.counter_delta_minor
                        AND oi.currency = NEW.currency AND ii.currency = NEW.currency
                        AND oi.currency_scale = NEW.currency_scale AND ii.currency_scale = NEW.currency_scale
                        AND o.booking_date = NEW.booked_on AND i.booking_date = COALESCE(NEW.counter_booked_on, NEW.booked_on)
                        AND NOT EXISTS (SELECT 1 FROM staged_transfer_reversals r WHERE r.reconciliation_id = t.id)
                        AND (SELECT count(*) FROM staged_transfer_active_legs a WHERE a.reconciliation_id = t.id
                            AND a.statement_import_row_id IN (o.id, i.id)) = 2
                ) THEN
                    RAISE EXCEPTION 'Invalid reconciled ledger transfer' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_validate_p2_standalone() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.provenance = 'p2_standalone' AND NOT EXISTS (
                    SELECT 1 FROM statement_import_rows r JOIN statement_imports i ON i.id = r.statement_import_id
                    WHERE r.id = NEW.canonical_movement_id AND i.user_id = NEW.user_id
                        AND i.asset_id = NEW.asset_id AND r.amount_minor = NEW.delta_minor
                        AND i.currency = NEW.currency AND i.currency_scale = NEW.currency_scale
                        AND r.booking_date = NEW.booked_on
                        AND ((NEW.source_kind = 'salary_receipt' AND EXISTS (
                            SELECT 1 FROM salary_receipt_active a
                            JOIN salary_receipt_allocations l ON l.movement_id = a.movement_id AND l.decision_id = a.decision_id
                            JOIN salary_receipt_decisions d ON d.id = a.decision_id
                            JOIN p2_active_movement_reservations res ON res.movement_id = a.movement_id AND res.role = 'salary'
                            WHERE a.movement_id = r.id AND d.id = NEW.salary_decision_id AND d.user_id = NEW.user_id
                                AND l.amount_minor = NEW.delta_minor
                                AND NOT EXISTS (SELECT 1 FROM salary_receipt_reversals rev WHERE rev.decision_id = d.id)
                        )) OR (NEW.source_kind <> 'salary_receipt'
                            AND NOT EXISTS (SELECT 1 FROM p2_active_movement_reservations a WHERE a.movement_id = r.id)
                            AND NOT EXISTS (SELECT 1 FROM salary_receipt_allocations s WHERE s.movement_id = r.id)))
                        AND NOT EXISTS (SELECT 1 FROM staged_transfer_reconciliations t WHERE t.user_id = NEW.user_id
                            AND r.id IN (t.outflow_row_id, t.inflow_row_id))
                ) THEN
                    RAISE EXCEPTION 'Invalid standalone ledger evidence' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_require_canonical_sources() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NEW.provenance = 'p2_reconciled' AND NOT EXISTS (
                    SELECT 1 FROM staged_transfer_reconciliations t
                    JOIN ledger_posting_sources o ON o.posting_id = NEW.id AND o.source_row_id = t.outflow_row_id
                        AND o.canonical_row_id = t.outflow_row_id
                    JOIN ledger_posting_sources i ON i.posting_id = NEW.id AND i.source_row_id = t.inflow_row_id
                        AND i.canonical_row_id = t.inflow_row_id
                    WHERE t.id = NEW.reconciliation_id
                ) OR NEW.provenance = 'p2_standalone' AND NOT EXISTS (
                    SELECT 1 FROM ledger_posting_sources s WHERE s.posting_id = NEW.id
                        AND s.source_row_id = NEW.canonical_movement_id AND s.canonical_row_id = NEW.canonical_movement_id
                ) THEN
                    RAISE EXCEPTION 'Missing canonical ledger source' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER ledger_standalone_guard BEFORE INSERT ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_p2_standalone();
            CREATE CONSTRAINT TRIGGER ledger_canonical_sources_required AFTER INSERT ON ledger_postings
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION ledger_require_canonical_sources();

            CREATE TRIGGER ledger_postings_p2_guard BEFORE INSERT ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_p2_transfer();
            CREATE TRIGGER ledger_source_guard BEFORE INSERT ON ledger_posting_sources
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_p2_source();

            CREATE UNIQUE INDEX ledger_single_opening ON ledger_postings (user_id, asset_id) WHERE kind = 'opening';
            CREATE INDEX ledger_primary_history ON ledger_postings (user_id, asset_id, booked_on, recorded_at);
            CREATE INDEX ledger_counter_history ON ledger_postings (user_id, counter_asset_id, (COALESCE(counter_booked_on, booked_on)), recorded_at)
                WHERE counter_asset_id IS NOT NULL;

            CREATE OR REPLACE VIEW ledger_entries AS
                SELECT id AS posting_id, user_id, asset_id, currency, currency_scale, delta_minor,
                    booked_on, effective_on, recorded_at, kind, 1 AS leg
                FROM ledger_postings
                UNION ALL
                SELECT id, user_id, counter_asset_id, currency, currency_scale, counter_delta_minor,
                    COALESCE(counter_booked_on, booked_on), COALESCE(counter_effective_on, counter_booked_on, effective_on), recorded_at, kind, 2
                FROM ledger_postings WHERE counter_asset_id IS NOT NULL;

            CREATE OR REPLACE FUNCTION ledger_reject_mutation() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Accounting journal records are immutable' USING ERRCODE = '23514';
            END;
            $$;

            CREATE OR REPLACE FUNCTION ledger_validate_reversal() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE original ledger_postings%ROWTYPE;
            BEGIN
                IF NEW.kind = 'reversal' THEN
                    SELECT * INTO original FROM ledger_postings WHERE user_id = NEW.user_id AND id = NEW.reversal_of;
                    IF NOT FOUND OR original.kind IN ('opening', 'reversal')
                        OR (NEW.provenance = 'manual_declared' AND original.provenance <> 'manual_declared')
                        OR (NEW.provenance = 'p2_correction' AND original.provenance NOT IN ('p2_reconciled', 'p2_standalone'))
                        OR NEW.asset_id IS DISTINCT FROM original.asset_id
                        OR NEW.counter_asset_id IS DISTINCT FROM original.counter_asset_id
                        OR NEW.currency IS DISTINCT FROM original.currency
                        OR NEW.currency_scale IS DISTINCT FROM original.currency_scale
                        OR NEW.delta_minor IS DISTINCT FROM -original.delta_minor
                        OR NEW.counter_delta_minor IS DISTINCT FROM -original.counter_delta_minor
                        OR NEW.effective_on IS DISTINCT FROM original.effective_on
                        OR NEW.booked_on < COALESCE(original.counter_booked_on, original.booked_on)
                        OR NEW.counter_effective_on IS DISTINCT FROM original.counter_booked_on THEN
                        RAISE EXCEPTION 'Invalid accounting reversal' USING ERRCODE = '23514';
                    END IF;
                    IF NEW.provenance = 'p2_correction' AND NOT (
                        (NEW.correction_basis = 'source_invalidated' AND EXISTS (
                            SELECT 1 FROM ledger_invalidated_sources s WHERE s.user_id = NEW.user_id
                            AND s.posting_id = original.id AND s.source_row_id = NEW.correction_source_id
                            AND s.observed_revision = NEW.correction_document_revision))
                        OR (NEW.correction_basis = 'transfer_reversed' AND EXISTS (
                            SELECT 1 FROM staged_transfer_reversals r WHERE r.id = NEW.correction_reversal_id
                            AND r.reconciliation_id = original.reconciliation_id))
                    ) THEN
                        RAISE EXCEPTION 'No verified invalidation for accounting correction' USING ERRCODE = '23514';
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$;

            CREATE TRIGGER ledger_postings_reversal BEFORE INSERT ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_reversal();
            CREATE TRIGGER ledger_postings_immutable BEFORE UPDATE OR DELETE ON ledger_postings
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER ledger_sources_immutable BEFORE UPDATE OR DELETE ON ledger_posting_sources
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            CREATE TRIGGER ledger_accounts_immutable BEFORE UPDATE OR DELETE ON ledger_accounts
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_postings')->exists() || DB::table('ledger_accounts')->exists()) {
            throw new \RuntimeException('Refusing to remove a populated accounting journal.');
        }
        DB::unprepared('DROP VIEW ledger_entries; DROP VIEW ledger_invalidated_sources; DROP TABLE ledger_posting_sources; DROP TABLE ledger_postings; DROP TABLE ledger_accounts; DROP FUNCTION ledger_reject_mutation(); DROP FUNCTION ledger_validate_reversal(); DROP FUNCTION ledger_validate_p2_source(); DROP FUNCTION ledger_validate_p2_transfer(); DROP FUNCTION ledger_validate_p2_standalone(); DROP FUNCTION ledger_require_canonical_sources();');
    }
};
