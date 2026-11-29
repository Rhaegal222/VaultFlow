<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Recorded lifecycle events at a knowledge-time cutoff, not historical source qualification. */
final class TransferDecisionTimeline
{
    public function at(User $owner, string $id, string $asOf): array
    {
        if (! Str::isUuid($id)) {
            abort(404);
        }
        // Explicit offset and second precision; no local-time or relative-date guessing.
        if (! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-](?:0\d|1[0-4]):[0-5]\d)$/D', $asOf)) {
            $this->fail();
        }
        $normalized = str_ends_with($asOf, 'Z') ? substr($asOf, 0, -1).'+00:00' : $asOf;
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $normalized);
        if ($parsed === false || $parsed->format('Y-m-d\TH:i:sP') !== $normalized) {
            $this->fail();
        }
        $cutoff = CarbonImmutable::instance($parsed)->utc();
        if ($cutoff->greaterThan(now())) {
            $this->fail();
        }

        return DB::transaction(function () use ($owner, $id, $cutoff): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $pair = DB::table('staged_transfer_reconciliations')->where('user_id', $owner->getKey())->where('id', $id)->first();
            $rejected = $pair === null;
            if ($rejected) {
                $pair = DB::table('staged_transfer_rejections')->where('user_id', $owner->getKey())->where('id', $id)->first();
            }
            abort_if($pair === null, 404);
            $result = ['id' => $id, 'as_of' => $cutoff->format('Y-m-d\TH:i:sP'),
                'basis' => 'recorded_decision_lifecycle', 'source_validity_as_of' => null,
                'coverage_as_of' => null, 'posting_authority' => false,
                'status' => 'not_recorded', 'events' => [], 'evidence_status' => null];
            $decided = CarbonImmutable::parse($pair->decided_at)->utc();
            if ($decided->greaterThan($cutoff)) {
                return $result;
            }
            $result['evidence_status'] = (new TransferDecisionEvidence())->forDecision($owner, $id)['status'];
            $result['status'] = $rejected ? 'rejected' : 'confirmed';
            $result['events'][] = $this->event($pair->id, $result['status'], $decided);
            if ($rejected) {
                $reopening = DB::table('staged_transfer_reopenings')->where('rejection_id', $id)->first(['id', 'reopened_at']);
                if ($reopening !== null) {
                    $reopened = CarbonImmutable::parse($reopening->reopened_at)->utc();
                    if ($reopened->lessThan($decided)) {
                        $this->fail();
                    }
                    if ($reopened->lessThanOrEqualTo($cutoff)) {
                        $result['status'] = 'reopened';
                        $result['events'][] = $this->event($reopening->id, 'reopened', $reopened);
                        $next = DB::table('staged_transfer_reconciliations')->where('user_id', $owner->getKey())
                            ->where('outflow_row_id', $pair->outflow_row_id)->where('inflow_row_id', $pair->inflow_row_id)
                            ->first(['id', 'decided_at', 'decision_kind']);
                        if ($next !== null) {
                            $confirmed = CarbonImmutable::parse($next->decided_at)->utc();
                            if ($confirmed->lessThan($reopened) || $next->decision_kind === 'exact') {
                                $this->fail();
                            }
                            if ($confirmed->lessThanOrEqualTo($cutoff)) {
                                $result['status'] = 'superseded';
                                $result['events'][] = $this->event($next->id, 'superseded', $confirmed);
                            }
                        }
                    }
                }
            } else {
                $reversal = DB::table('staged_transfer_reversals')->where('reconciliation_id', $id)->first(['id', 'reversed_at']);
                if ($reversal !== null) {
                    $reversed = CarbonImmutable::parse($reversal->reversed_at)->utc();
                    if ($reversed->lessThan($decided)) {
                        $this->fail();
                    }
                    if ($reversed->lessThanOrEqualTo($cutoff)) {
                        $result['status'] = 'reversed';
                        $result['events'][] = $this->event($reversal->id, 'reversed', $reversed);
                    }
                }
            }
            return $result;
        }, 3);
    }

    private function event(string $id, string $kind, CarbonImmutable $at): array
    {
        return ['id' => $id, 'kind' => $kind, 'recorded_at' => $at->format('Y-m-d\TH:i:s.uP')];
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['as_of' => 'A valid past or current offset-aware timestamp and consistent decision history are required.']);
    }
}
