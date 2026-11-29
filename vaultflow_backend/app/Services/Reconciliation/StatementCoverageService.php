<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use InvalidArgumentException;

/** Pure interval kernel. Call separately for scoped document/import/posting evidence.
 * The caller must filter invalid/revoked/superseded revisions and verify ownership.
 */
final class StatementCoverageService
{
    /** @param list<DateRange> $intervals
     * @return array{covered:list<DateRange>,missing:list<DateRange>,status:string}
     */
    public function calculate(DateRange $requested, array $intervals): array
    {
        $clipped = [];
        foreach ($intervals as $interval) {
            if (! $interval instanceof DateRange) {
                throw new InvalidArgumentException('Invalid coverage evidence.');
            }
            $start = max($requested->start, $interval->start);
            $end = min($requested->end, $interval->end);
            if ($start <= $end) {
                $clipped[] = new DateRange($start, $end);
            }
        }
        usort($clipped, static fn (DateRange $a, DateRange $b): int => [$a->start, $a->end] <=> [$b->start, $b->end]);

        $covered = [];
        foreach ($clipped as $interval) {
            $last = array_key_last($covered);
            if ($last !== null && ($interval->start <= $covered[$last]->end
                || DateRange::date($covered[$last]->end)->diff(DateRange::date($interval->start))->days === 1)) {
                $covered[$last] = new DateRange($covered[$last]->start, max($covered[$last]->end, $interval->end));
            } else {
                $covered[] = $interval;
            }
        }

        $missing = [];
        $cursor = $requested->start;
        foreach ($covered as $interval) {
            if ($cursor < $interval->start) {
                $missing[] = new DateRange($cursor, DateRange::date($interval->start)->modify('-1 day')->format('Y-m-d'));
            }
            if ($interval->end === $requested->end) {
                $cursor = null;
                break;
            }
            $cursor = DateRange::date($interval->end)->modify('+1 day')->format('Y-m-d');
        }
        if ($cursor !== null) {
            $missing[] = new DateRange($cursor, $requested->end);
        }

        return [
            'covered' => $covered,
            'missing' => $missing,
            'status' => $covered === [] ? 'unobserved' : ($missing === [] ? 'complete' : 'partial'),
        ];
    }
}
