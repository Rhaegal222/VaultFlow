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
                IF EXISTS (SELECT 1 FROM ledger_postings WHERE left(operation_key, 10) = 'manual.v1:') THEN
                    RAISE EXCEPTION 'Existing reserved manual key requires explicit review' USING ERRCODE = '23514';
                END IF;
            END;
            $$;

            ALTER TABLE ledger_postings
                ADD CONSTRAINT ledger_manual_receipt_ref_unique UNIQUE (user_id, id, operation_key, payload_digest, kind),
                ADD CONSTRAINT ledger_manual_reserved_shape CHECK (
                    left(operation_key, 10) <> 'manual.v1:' OR (
                        operation_key ~ '^manual[.]v1:[0-9a-f]{64}$'
                        AND provenance = 'manual_declared'
                        AND kind IN ('opening', 'deposit', 'withdrawal', 'set', 'transfer')
                        AND reconciliation_id IS NULL AND canonical_movement_id IS NULL
                        AND source_kind IS NULL AND salary_decision_id IS NULL AND reversal_of IS NULL
                    )
                );

            CREATE TABLE manual_ingress_receipts (
                user_id bigint NOT NULL,
                operation_id uuid NOT NULL,
                declaration_digest varchar(64) NOT NULL CHECK (declaration_digest ~ '^[0-9a-f]{64}$'),
                operation_key varchar(74) NOT NULL CHECK (
                    operation_key = ('manual.v1:' || encode(sha256(convert_to(
                        '[1,"manual_ingress_operation",' || user_id::text || ',"' || operation_id::text || '"]', 'UTF8'
                    )), 'hex'))
                ),
                journal_digest varchar(64) NOT NULL CHECK (
                    journal_digest = encode(sha256(convert_to(
                        '[1,"manual_ingress_journal",' || user_id::text || ',"' || operation_id::text || '","'
                        || declaration_digest || '"]', 'UTF8'
                    )), 'hex')
                ),
                kind varchar(16) NOT NULL CHECK (kind IN ('opening', 'deposit', 'withdrawal', 'set', 'transfer')),
                posting_id uuid NOT NULL UNIQUE,
                recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
                contract_version smallint NOT NULL CHECK (contract_version = 1),
                PRIMARY KEY (user_id, operation_id),
                UNIQUE (user_id, operation_key),
                FOREIGN KEY (user_id, posting_id, operation_key, journal_digest, kind)
                    REFERENCES ledger_postings (user_id, id, operation_key, payload_digest, kind) ON DELETE RESTRICT
            );

            CREATE OR REPLACE FUNCTION p3_require_manual_ingress_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM manual_ingress_receipts r WHERE r.user_id = NEW.user_id
                        AND r.posting_id = NEW.id AND r.operation_key = NEW.operation_key
                        AND r.journal_digest = NEW.payload_digest AND r.kind = NEW.kind
                ) THEN
                    RAISE EXCEPTION 'Reserved manual posting requires an exact receipt' USING ERRCODE = '23514';
                END IF;
                RETURN NEW;
            END;
            $$;
            CREATE CONSTRAINT TRIGGER ledger_manual_receipt_required AFTER INSERT ON ledger_postings
                DEFERRABLE INITIALLY DEFERRED FOR EACH ROW
                WHEN (left(NEW.operation_key, 10) = 'manual.v1:')
                EXECUTE FUNCTION p3_require_manual_ingress_receipt();

            CREATE OR REPLACE FUNCTION p3_guard_manual_ingress_receipt() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                RAISE EXCEPTION 'Manual ingress receipt is immutable' USING ERRCODE = '23514';
            END;
            $$;
            CREATE TRIGGER manual_ingress_receipt_immutable BEFORE UPDATE OR DELETE ON manual_ingress_receipts
                FOR EACH ROW EXECUTE FUNCTION p3_guard_manual_ingress_receipt();
            CREATE TRIGGER manual_ingress_receipt_no_truncate BEFORE TRUNCATE ON manual_ingress_receipts
                FOR EACH STATEMENT EXECUTE FUNCTION p3_guard_manual_ingress_receipt();
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            LOCK TABLE ledger_postings, manual_ingress_receipts IN ACCESS EXCLUSIVE MODE;
            DO $$
            BEGIN
                IF EXISTS (SELECT 1 FROM manual_ingress_receipts)
                    OR EXISTS (SELECT 1 FROM ledger_postings WHERE left(operation_key, 10) = 'manual.v1:') THEN
                    RAISE EXCEPTION 'Manual ingress retention requires review before rollback' USING ERRCODE = '23514';
                END IF;
            END;
            $$;
            DROP TRIGGER ledger_manual_receipt_required ON ledger_postings;
            DROP TABLE manual_ingress_receipts;
            ALTER TABLE ledger_postings DROP CONSTRAINT ledger_manual_reserved_shape,
                DROP CONSTRAINT ledger_manual_receipt_ref_unique;
            DROP FUNCTION p3_require_manual_ingress_receipt();
            DROP FUNCTION p3_guard_manual_ingress_receipt();
            SQL);
    }
};
