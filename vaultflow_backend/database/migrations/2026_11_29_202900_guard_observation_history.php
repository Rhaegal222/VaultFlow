<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_observation_review_scope_ok(
    owner_key bigint, asset_key uuid, metric_key text, denomination text,
    policy_key uuid, revision_key uuid, cutoff timestamptz
) RETURNS boolean LANGUAGE sql STABLE AS $$
    SELECT EXISTS (
        SELECT 1 FROM observation_revisions r
        JOIN observation_streams s ON s.id = r.stream_id
        JOIN observation_selection_policies p ON p.id = policy_key
        WHERE r.id = revision_key AND s.user_id = owner_key AND s.asset_id = asset_key
          AND s.metric = metric_key AND COALESCE(s.currency, '---') = denomination
          AND p.user_id = owner_key AND p.metric = metric_key
          AND p.known_at <= cutoff AND r.known_at <= cutoff
          AND r.state = 'recorded' AND r.exact_value IS NOT NULL
    );
$$;

DO $$
BEGIN
    IF EXISTS (SELECT 1 FROM observation_selection_pins p
        WHERE NOT p2_observation_review_scope_ok(p.user_id, p.asset_id, p.metric, p.currency_key, p.policy_id, p.revision_id, p.known_at))
       OR EXISTS (SELECT 1 FROM observation_discrepancy_reviews d
        WHERE NOT p2_observation_review_scope_ok(d.user_id, d.asset_id, d.metric, d.currency_key, d.policy_id, d.revision_a, d.known_at)
           OR NOT p2_observation_review_scope_ok(d.user_id, d.asset_id, d.metric, d.currency_key, d.policy_id, d.revision_b, d.known_at))
    THEN RAISE EXCEPTION 'Existing observation review scope requires review' USING ERRCODE = '23514'; END IF;
END;
$$;

CREATE OR REPLACE FUNCTION p2_guard_observation_review_scope() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_TABLE_NAME = 'observation_selection_pins' THEN
        IF NOT p2_observation_review_scope_ok(NEW.user_id, NEW.asset_id, NEW.metric, NEW.currency_key, NEW.policy_id, NEW.revision_id, NEW.known_at)
        THEN RAISE EXCEPTION 'Invalid observation pin scope' USING ERRCODE = '23514'; END IF;
    ELSE
        IF NOT p2_observation_review_scope_ok(NEW.user_id, NEW.asset_id, NEW.metric, NEW.currency_key, NEW.policy_id, NEW.revision_a, NEW.known_at)
           OR NOT p2_observation_review_scope_ok(NEW.user_id, NEW.asset_id, NEW.metric, NEW.currency_key, NEW.policy_id, NEW.revision_b, NEW.known_at)
        THEN RAISE EXCEPTION 'Invalid observation discrepancy scope' USING ERRCODE = '23514'; END IF;
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION p2_guard_observation_history() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    owner_key bigint;
BEGIN
    IF TG_OP = 'UPDATE' THEN
        RAISE EXCEPTION 'Observation history is immutable' USING ERRCODE = '23514';
    END IF;
    IF TG_TABLE_NAME = 'observation_revisions' THEN
        SELECT user_id INTO owner_key FROM observation_streams WHERE id = OLD.stream_id;
    ELSE
        owner_key := OLD.user_id;
    END IF;
    IF owner_key IS NULL OR NOT EXISTS (SELECT 1 FROM users WHERE id = owner_key) THEN
        RETURN OLD;
    END IF;
    RAISE EXCEPTION 'Observation history cannot be deleted while owner exists' USING ERRCODE = '23514';
END;
$$;
SQL);
        foreach (['observation_streams', 'observation_revisions', 'observation_selection_policies', 'observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("CREATE TRIGGER p2_observation_history_guard BEFORE UPDATE OR DELETE ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_guard_observation_history()");
        }
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("CREATE TRIGGER p2_observation_review_scope_guard BEFORE INSERT ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_guard_observation_review_scope()");
        }
    }

    public function down(): void
    {
        foreach (['observation_streams', 'observation_revisions', 'observation_selection_policies', 'observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS p2_observation_history_guard ON {$table}");
            DB::statement("DROP TRIGGER IF EXISTS p2_observation_review_scope_guard ON {$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_observation_history()');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_observation_review_scope()');
        DB::statement('DROP FUNCTION IF EXISTS p2_observation_review_scope_ok(bigint, uuid, text, text, uuid, uuid, timestamptz)');
    }
};
