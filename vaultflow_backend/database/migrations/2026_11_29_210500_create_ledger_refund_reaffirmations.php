<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE TABLE ledger_refund_reaffirmations (
                id uuid PRIMARY KEY,
                user_id bigint NOT NULL,
                link_id uuid NOT NULL REFERENCES ledger_refund_links (id) ON DELETE RESTRICT,
                version integer NOT NULL CHECK (version > 0),
                classification_id uuid NOT NULL,
                operation_key varchar(128) NOT NULL,
                payload_digest varchar(64) NOT NULL CHECK (payload_digest ~ '^[a-f0-9]{64}$'),
                encrypted_reason text NOT NULL,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                UNIQUE (link_id, version),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, classification_id) REFERENCES ledger_classification_revisions (user_id, id) ON DELETE RESTRICT
            );
            CREATE OR REPLACE FUNCTION ledger_validate_refund_reaffirmation() RETURNS trigger LANGUAGE plpgsql AS $$
            DECLARE l ledger_refund_links%ROWTYPE;
                r ledger_postings%ROWTYPE;
                e ledger_postings%ROWTYPE;
                previous ledger_refund_reaffirmations%ROWTYPE;
                accepted uuid;
            BEGIN
                PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
                SELECT * INTO l FROM ledger_refund_links WHERE id = NEW.link_id AND user_id = NEW.user_id;
                SELECT * INTO r FROM ledger_postings WHERE id = l.refund_id AND user_id = NEW.user_id;
                SELECT * INTO e FROM ledger_postings WHERE id = l.expense_id AND user_id = NEW.user_id;
                SELECT * INTO previous FROM ledger_refund_reaffirmations WHERE link_id = l.id AND user_id = NEW.user_id
                    ORDER BY version DESC LIMIT 1;
                SELECT id INTO accepted FROM ledger_classification_revisions WHERE user_id = NEW.user_id
                    AND posting_id = e.id AND decision_kind IN ('manual','accepted_ai') ORDER BY version DESC LIMIT 1;
                IF l.id IS NULL OR r.id IS NULL OR e.id IS NULL
                    OR NEW.version::bigint <> COALESCE(previous.version,0)::bigint + 1
                    OR NEW.classification_id IS NOT DISTINCT FROM COALESCE(previous.classification_id,l.classification_id)
                    OR NEW.classification_id IS DISTINCT FROM accepted
                    OR l.refund_digest <> r.payload_digest OR l.expense_digest <> e.payload_digest
                    OR NOT EXISTS (SELECT 1 FROM ledger_classification_revisions c WHERE c.id = accepted
                        AND c.user_id = NEW.user_id AND c.posting_id = e.id
                        AND c.economic_kind = 'expense' AND c.evidence_digest = e.payload_digest)
                    OR EXISTS (SELECT 1 FROM ledger_postings p WHERE p.reversal_of IN (r.id,e.id))
                    OR EXISTS (SELECT 1 FROM ledger_invalidated_sources x WHERE x.posting_id IN (r.id,e.id))
                    OR EXISTS (SELECT 1 FROM ledger_period_closures c WHERE c.user_id = NEW.user_id
                        AND c.asset_id = r.asset_id AND r.booked_on < (c.month_start + interval '1 month')::date)
                THEN RAISE EXCEPTION 'Invalid refund reaffirmation' USING ERRCODE = '23514'; END IF;
                NEW.recorded_at := clock_timestamp();
                RETURN NEW;
            END;
            $$;
            CREATE TRIGGER ledger_refund_reaffirmation_guard BEFORE INSERT ON ledger_refund_reaffirmations
                FOR EACH ROW EXECUTE FUNCTION ledger_validate_refund_reaffirmation();
            CREATE TRIGGER ledger_refund_reaffirmation_immutable BEFORE UPDATE OR DELETE ON ledger_refund_reaffirmations
                FOR EACH ROW EXECUTE FUNCTION ledger_reject_mutation();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('ledger_refund_reaffirmations')->exists()) {
            throw new \RuntimeException('Refusing to remove populated refund reaffirmation history.');
        }
        DB::unprepared('DROP TABLE ledger_refund_reaffirmations; DROP FUNCTION ledger_validate_refund_reaffirmation();');
    }
};
