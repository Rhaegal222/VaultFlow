<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Intent evidence only. This table is never an active identity projection.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statement_revision_activation_intents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('command_id');
            $table->uuid('current_import_id');
            $table->uuid('review_id');
            $table->timestampTz('recorded_at', 6);
            $table->string('request_digest', 64);
            $table->string('evidence_digest', 64);
            $table->text('encrypted_evidence');
            $table->unique(['user_id', 'command_id']);
        });
        DB::unprepared(<<<'SQL'
ALTER TABLE statement_revision_activation_intents
    ADD CONSTRAINT p2_revision_intent_shape CHECK (
        request_digest ~ '^[0-9a-f]{64}$' AND evidence_digest ~ '^[0-9a-f]{64}$'
        AND length(encrypted_evidence) BETWEEN 1 AND 16000000
    );
CREATE OR REPLACE FUNCTION p2_guard_revision_activation_intent() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NOT EXISTS (
            SELECT 1 FROM statement_revision_reviews r
            JOIN statement_imports i ON i.id = r.current_import_id
            WHERE r.id = NEW.review_id AND r.current_import_id = NEW.current_import_id
                AND r.user_id = NEW.user_id AND i.user_id = NEW.user_id
        ) THEN
            RAISE EXCEPTION 'Invalid revision intent scope' USING ERRCODE = '23514';
        END IF;
        RETURN NEW;
    END IF;
    IF TG_OP = 'DELETE' AND NOT EXISTS (SELECT 1 FROM users WHERE id = OLD.user_id) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Revision activation intent history is immutable' USING ERRCODE = '23514';
END;
$$;
CREATE TRIGGER p2_revision_intent_guard BEFORE INSERT OR UPDATE OR DELETE
    ON statement_revision_activation_intents FOR EACH ROW
    EXECUTE FUNCTION p2_guard_revision_activation_intent();
CREATE TRIGGER p2_revision_intent_truncate_guard BEFORE TRUNCATE
    ON statement_revision_activation_intents FOR EACH STATEMENT
    EXECUTE FUNCTION p2_guard_revision_activation_intent();
SQL);
    }

    public function down(): void
    {
        if (DB::table('statement_revision_activation_intents')->exists()) {
            throw new \RuntimeException('Revision intent history requires review before rollback.');
        }
        Schema::dropIfExists('statement_revision_activation_intents');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_revision_activation_intent()');
    }
};
