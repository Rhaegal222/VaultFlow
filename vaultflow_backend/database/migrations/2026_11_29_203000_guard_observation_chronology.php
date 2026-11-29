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
        Schema::table('observation_discrepancy_reviews', fn (Blueprint $t) => $t->date('effective_cutoff')->nullable());

        // Preserve historical rows, but never silently normalize inconsistent version sequences.
        foreach ([
            'observation_revisions' => 'stream_id',
            'observation_selection_policies' => 'user_id, metric',
            'observation_selection_pins' => 'user_id, asset_id, policy_id, metric, currency_key',
        ] as $table => $partition) {
            DB::unprepared("DO \$\$ BEGIN IF EXISTS (SELECT 1 FROM (SELECT version, known_at,
                row_number() OVER (PARTITION BY {$partition} ORDER BY version) AS expected_version,
                lag(known_at) OVER (PARTITION BY {$partition} ORDER BY version) AS previous_known_at
                FROM {$table}) h WHERE version <> expected_version OR known_at < previous_known_at)
                THEN RAISE EXCEPTION 'Existing observation chronology requires review' USING ERRCODE = '23514'; END IF; END; \$\$;");
        }

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION p2_guard_observation_chronology() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    owner_key bigint;
    prior record;
    metric_key text;
BEGIN
    IF TG_TABLE_NAME = 'observation_revisions' THEN
        SELECT user_id, metric INTO owner_key, metric_key FROM observation_streams WHERE id = NEW.stream_id;
        IF owner_key IS NULL THEN RAISE EXCEPTION 'Invalid observation stream' USING ERRCODE = '23514'; END IF;
        PERFORM 1 FROM users WHERE id = owner_key FOR UPDATE;
        SELECT version, known_at INTO prior FROM observation_revisions WHERE stream_id = NEW.stream_id ORDER BY version DESC LIMIT 1;
        IF (NEW.version = 1 AND NEW.state = 'withdrawn')
           OR (metric_key = 'quote' AND NEW.exact_value IS NOT NULL AND NEW.exact_value::numeric < 0)
        THEN RAISE EXCEPTION 'Invalid observation revision' USING ERRCODE = '23514'; END IF;
    ELSIF TG_TABLE_NAME = 'observation_selection_policies' THEN
        PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
        SELECT version, known_at INTO prior FROM observation_selection_policies
            WHERE user_id = NEW.user_id AND metric = NEW.metric ORDER BY version DESC LIMIT 1;
    ELSE
        PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
        SELECT version, known_at INTO prior FROM observation_selection_pins
            WHERE user_id = NEW.user_id AND asset_id = NEW.asset_id AND policy_id = NEW.policy_id
            AND metric = NEW.metric AND currency_key = NEW.currency_key ORDER BY version DESC LIMIT 1;
    END IF;
    IF NEW.version <> COALESCE(prior.version, 0) + 1
       OR (prior.known_at IS NOT NULL AND NEW.known_at < prior.known_at)
    THEN RAISE EXCEPTION 'Invalid observation version chronology' USING ERRCODE = '23514'; END IF;
    RETURN NEW;
END;
$$;

-- Match the existing selector: one latest effective stream per source and
-- denomination, latest revision known at the cutoff, including tombstones.
CREATE OR REPLACE FUNCTION p2_observation_candidate_at(
    revision_key uuid, effective_cutoff date, knowledge_cutoff timestamptz
) RETURNS boolean LANGUAGE sql STABLE AS $$
    SELECT EXISTS (
        SELECT 1 FROM observation_revisions r
        JOIN observation_streams s ON s.id = r.stream_id
        WHERE r.id = revision_key AND r.known_at <= knowledge_cutoff
          AND s.effective_on <= effective_cutoff
          AND r.state = 'recorded' AND r.exact_value IS NOT NULL
          AND NOT EXISTS (
              SELECT 1 FROM observation_streams ns JOIN observation_revisions nr ON nr.stream_id = ns.id
              WHERE ns.user_id = s.user_id AND ns.asset_id = s.asset_id AND ns.metric = s.metric
                AND ns.source_id = s.source_id AND ns.currency IS NOT DISTINCT FROM s.currency
                AND ns.effective_on <= effective_cutoff AND nr.known_at <= knowledge_cutoff
                AND (ns.effective_on > s.effective_on OR (ns.id = s.id AND nr.version > r.version))
          )
    );
$$;

CREATE OR REPLACE FUNCTION p2_guard_observation_candidate_membership() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    PERFORM 1 FROM users WHERE id = NEW.user_id FOR UPDATE;
    IF TG_TABLE_NAME = 'observation_selection_pins' THEN
        IF NOT p2_observation_candidate_at(NEW.revision_id, NEW.valid_from, NEW.known_at)
        THEN RAISE EXCEPTION 'Pin does not reference a current source candidate' USING ERRCODE = '23514'; END IF;
    ELSE
        IF NEW.effective_cutoff IS NULL
           OR NOT p2_observation_candidate_at(NEW.revision_a, NEW.effective_cutoff, NEW.known_at)
           OR NOT p2_observation_candidate_at(NEW.revision_b, NEW.effective_cutoff, NEW.known_at)
           OR NOT EXISTS (
               SELECT 1 FROM observation_revisions a JOIN observation_streams sa ON sa.id = a.stream_id
               CROSS JOIN observation_revisions b JOIN observation_streams sb ON sb.id = b.stream_id
               JOIN observation_selection_policies p ON p.id = NEW.policy_id
               WHERE a.id = NEW.revision_a AND b.id = NEW.revision_b
                 AND sa.source_id <> sb.source_id AND sa.effective_on = sb.effective_on
                 AND a.exact_value::numeric <> b.exact_value::numeric
                 AND (CASE WHEN sa.provenance = 'manual' THEN p.manual_rank ELSE p.estimate_rank END)
                   = (CASE WHEN sb.provenance = 'manual' THEN p.manual_rank ELSE p.estimate_rank END)
           )
        THEN RAISE EXCEPTION 'Invalid observation discrepancy candidates' USING ERRCODE = '23514'; END IF;
    END IF;
    RETURN NEW;
END;
$$;
SQL);
        foreach (['observation_revisions', 'observation_selection_policies', 'observation_selection_pins'] as $table) {
            DB::statement("CREATE TRIGGER p2_observation_chronology_guard BEFORE INSERT ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_guard_observation_chronology()");
        }
        foreach (['observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("CREATE TRIGGER p2_observation_candidate_guard BEFORE INSERT ON {$table} FOR EACH ROW EXECUTE FUNCTION p2_guard_observation_candidate_membership()");
        }
    }

    public function down(): void
    {
        if (DB::table('observation_discrepancy_reviews')->whereNotNull('effective_cutoff')->exists()) {
            throw new \RuntimeException('Observation review cutoff evidence requires review before rollback.');
        }
        foreach (['observation_revisions', 'observation_selection_policies', 'observation_selection_pins', 'observation_discrepancy_reviews'] as $table) {
            DB::statement("DROP TRIGGER IF EXISTS p2_observation_chronology_guard ON {$table}");
            DB::statement("DROP TRIGGER IF EXISTS p2_observation_candidate_guard ON {$table}");
        }
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_observation_chronology()');
        DB::statement('DROP FUNCTION IF EXISTS p2_guard_observation_candidate_membership()');
        DB::statement('DROP FUNCTION IF EXISTS p2_observation_candidate_at(uuid, date, timestamptz)');
        Schema::table('observation_discrepancy_reviews', fn (Blueprint $t) => $t->dropColumn('effective_cutoff'));
    }
};
