<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_refund_links (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                refund_id uuid NOT NULL UNIQUE,
                expense_id uuid NOT NULL,
                classification_id uuid NOT NULL,
                refund_digest varchar(64) NOT NULL,
                expense_digest varchar(64) NOT NULL,
                operation_key varchar(128) NOT NULL,
                payload_digest varchar(64) NOT NULL,
                encrypted_reason text NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, refund_id) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, expense_id) REFERENCES ledger_postings (user_id, id) ON DELETE RESTRICT,
                FOREIGN KEY (user_id, classification_id) REFERENCES ledger_classification_revisions (user_id, id) ON DELETE RESTRICT,
                CHECK (refund_id <> expense_id),
                CHECK (refund_digest ~ '^[a-f0-9]{64}$' AND expense_digest ~ '^[a-f0-9]{64}$' AND payload_digest ~ '^[a-f0-9]{64}$')
            );
            CREATE INDEX ledger_refund_expense_idx ON ledger_refund_links (user_id, expense_id);
            CREATE OR REPLACE FUNCTION ledger_validate_refund_link() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE r ledger_postings%ROWTYPE;
                e ledger_postings%ROWTYPE;
                accepted uuid;
                used numeric;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO r FROM ledger_postings WHERE id = NEW.refund_id AND user_id = NEW.user_id;
                SELECT * INTO e FROM ledger_postings WHERE id = NEW.expense_id AND user_id = NEW.user_id;
                SELECT id INTO accepted FROM ledger_classification_revisions WHERE user_id = NEW.user_id
                    AND posting_id = e.id AND decision_kind IN ('manual', 'accepted_ai') ORDER BY version DESC LIMIT 1;
                SELECT COALESCE(sum(p.delta_minor),0) INTO used FROM ledger_refund_links l
                    JOIN ledger_postings p ON p.id = l.refund_id WHERE l.user_id = NEW.user_id AND l.expense_id = e.id;
                IF r.id IS NULL OR e.id IS NULL OR r.provenance <> 'p2_standalone' OR e.provenance <> 'p2_standalone'
                    OR r.source_kind IS DISTINCT FROM 'refund' OR e.source_kind IS DISTINCT FROM 'card_payment'
                    OR r.kind <> 'deposit' OR e.kind <> 'withdrawal' OR r.delta_minor <= 0 OR e.delta_minor >= 0
                    OR r.asset_id <> e.asset_id OR r.currency <> e.currency OR r.currency_scale <> e.currency_scale
                    OR r.booked_on < e.booked_on OR date_trunc('month',r.booked_on) <> date_trunc('month',e.booked_on)
                    OR NEW.refund_digest <> r.payload_digest OR NEW.expense_digest <> e.payload_digest
                    OR NEW.classification_id IS DISTINCT FROM accepted
                    OR NOT EXISTS (SELECT 1 FROM ledger_classification_revisions c WHERE c.id = accepted
                        AND c.economic_kind = 'expense' AND c.evidence_digest = e.payload_digest)
                    OR used + r.delta_minor::numeric > -e.delta_minor::numeric
                    OR EXISTS (SELECT 1 FROM ledger_postings p WHERE p.reversal_of IN (r.id,e.id))
                    OR EXISTS (SELECT 1 FROM ledger_invalidated_sources x WHERE x.posting_id IN (r.id,e.id))
                    OR EXISTS (SELECT 1 FROM ledger_period_closures c WHERE c.user_id = NEW.user_id
                        AND c.asset_id = r.asset_id AND r.booked_on < (c.month_start + interval '1 month')::date)
                THEN RAISE EXCEPTION 'Invalid refund allocation' USING ERRCODE = '23514'; END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER ledger_refund_link_guard BEFORE INSERT ON ledger_refund_links
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_refund_link();
            CREATE TRIGGER ledger_refund_link_immutable BEFORE UPDATE OR DELETE ON ledger_refund_links
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_refund_links')->exists()) {
            throw new \RuntimeException('Refusing to remove populated refund history.');
        }
        DB::unprepared('DROP TABLE ledger_refund_links; DROP FUNCTION ledger_validate_refund_link();');
    }
};
