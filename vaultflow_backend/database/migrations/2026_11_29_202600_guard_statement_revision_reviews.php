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
        Schema::table('statement_revision_reviews', fn (Blueprint $t) => $t->unsignedBigInteger('user_id')->nullable());
        DB::statement('UPDATE statement_revision_reviews r SET user_id = i.user_id FROM statement_imports i WHERE i.id = r.current_import_id');
        DB::unprepared(<<<'SQL'
DO $$
BEGIN
    IF EXISTS (
        SELECT 1 FROM statement_revision_reviews r
        JOIN statement_imports c ON c.id = r.current_import_id
        JOIN statement_imports p ON p.id = r.previous_import_id
        JOIN document_extractions ce ON ce.id = c.document_extraction_id
        JOIN document_extractions pe ON pe.id = p.document_extraction_id
        WHERE c.user_id <> p.user_id OR c.financial_document_id <> p.financial_document_id
           OR c.asset_id <> p.asset_id OR c.currency <> p.currency OR c.currency_scale <> p.currency_scale
           OR ce.revision <= pe.revision
    ) THEN
        RAISE EXCEPTION 'Existing statement revision evidence requires review';
    END IF;
END;
$$;
ALTER TABLE statement_revision_reviews ALTER COLUMN user_id SET NOT NULL;
ALTER TABLE statement_imports ADD CONSTRAINT p2_revision_import_owner UNIQUE (user_id, id);
ALTER TABLE statement_revision_reviews ADD CONSTRAINT p2_revision_owner FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
ALTER TABLE statement_revision_reviews ADD CONSTRAINT p2_revision_current_owner FOREIGN KEY (user_id, current_import_id) REFERENCES statement_imports(user_id, id) ON DELETE CASCADE;
ALTER TABLE statement_revision_reviews ADD CONSTRAINT p2_revision_previous_owner FOREIGN KEY (user_id, previous_import_id) REFERENCES statement_imports(user_id, id) ON DELETE CASCADE;
CREATE OR REPLACE FUNCTION p2_guard_statement_revision_review() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    c record;
    p record;
    d record;
    latest uuid;
BEGIN
    IF TG_OP <> 'INSERT' THEN
        IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
            RETURN OLD;
        END IF;
        RAISE EXCEPTION 'Statement revision receipt is immutable' USING ERRCODE = '23514';
    END IF;
    SELECT i.*, e.revision INTO c FROM statement_imports i JOIN document_extractions e ON e.id = i.document_extraction_id
        WHERE i.id = NEW.current_import_id AND i.user_id = NEW.user_id;
    IF NOT FOUND THEN RAISE EXCEPTION 'Invalid statement revision scope' USING ERRCODE = '23514'; END IF;
    SELECT * INTO d FROM financial_documents WHERE id = c.financial_document_id AND user_id = NEW.user_id FOR UPDATE;
    IF NOT FOUND THEN RAISE EXCEPTION 'Invalid statement revision scope' USING ERRCODE = '23514'; END IF;
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    SELECT i.*, e.revision INTO p FROM statement_imports i JOIN document_extractions e ON e.id = i.document_extraction_id
        WHERE i.id = NEW.previous_import_id AND i.user_id = NEW.user_id;
    IF NOT FOUND OR p.financial_document_id <> c.financial_document_id OR p.asset_id <> c.asset_id
       OR p.currency <> c.currency OR p.currency_scale <> c.currency_scale OR p.revision >= c.revision
       OR d.revision <> c.revision OR d.status <> 'validated' OR d.validation_status <> 'validated'
       OR NOT EXISTS (SELECT 1 FROM document_reviews WHERE document_extraction_id = c.document_extraction_id AND decision = 'confirm')
       OR NOT EXISTS (SELECT 1 FROM document_reviews WHERE document_extraction_id = p.document_extraction_id AND decision = 'confirm')
    THEN RAISE EXCEPTION 'Invalid statement revision scope' USING ERRCODE = '23514'; END IF;
    SELECT i.id INTO latest FROM statement_imports i JOIN document_extractions e ON e.id = i.document_extraction_id
        WHERE i.user_id = NEW.user_id AND i.financial_document_id = c.financial_document_id AND e.revision < c.revision
        ORDER BY e.revision DESC LIMIT 1;
    IF latest IS DISTINCT FROM NEW.previous_import_id THEN
        RAISE EXCEPTION 'Invalid statement revision predecessor' USING ERRCODE = '23514';
    END IF;
    RETURN NEW;
END;
$$;
CREATE TRIGGER p2_statement_revision_review_guard BEFORE INSERT OR UPDATE OR DELETE ON statement_revision_reviews
    FOR EACH ROW EXECUTE FUNCTION p2_guard_statement_revision_review();
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS p2_statement_revision_review_guard ON statement_revision_reviews');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_statement_revision_review()');
        DB::statement('ALTER TABLE statement_revision_reviews DROP CONSTRAINT p2_revision_previous_owner, DROP CONSTRAINT p2_revision_current_owner, DROP CONSTRAINT p2_revision_owner');
        DB::statement('ALTER TABLE statement_imports DROP CONSTRAINT p2_revision_import_owner');
        Schema::table('statement_revision_reviews', fn (Blueprint $t) => $t->dropColumn('user_id'));
    }
};
