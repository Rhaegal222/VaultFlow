<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\Opportunities;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Internal metadata-only diagnostic. Caller-supplied owner ID is not authorization. */
final class DeclaredOpportunityReceiptReader
{
    public function inspect(int $ownerId, string $streamDigest, DateTimeImmutable $asOf,
        DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff): array
    {
        if ($ownerId < 1 || ! preg_match('/^[a-f0-9]{64}$/D', $streamDigest)) {
            throw new InvalidArgumentException('Invalid opportunity receipt scope.');
        }
        $row = DB::table('declared_opportunity_receipts')->where('user_id', $ownerId)
            ->where('stream_digest', $streamDigest)
            ->where('effective_at', '<=', self::instant($asOf))
            ->where('known_at', '<=', self::instant($knowledgeCutoff))
            ->where('recorded_at', '<=', self::instant($recordedCutoff))
            ->orderByDesc('sequence')->first();
        $state = match (true) {
            $row === null => 'missing',
            $row->state === 'withdrawn' => 'withdrawn',
            new DateTimeImmutable($row->available_until) < $asOf => 'expired',
            default => 'declared_available',
        };

        return [
            'schema' => 'declared_opportunity_receipt.v1',
            'status' => 'held',
            'lifecycle_status' => $state,
            'sequence' => $row === null ? null : (int) $row->sequence,
            'event_digest' => $row?->event_digest,
            'revision_digest' => $row?->revision_digest,
            'recorded_at' => $row === null ? null : self::instant(new DateTimeImmutable($row->recorded_at)),
            'definition_reconstructed' => false,
            'history_completeness_proven' => false,
            'provenance_verified' => false,
            'qualified' => false,
            'action_authority' => false,
        ];
    }

    private static function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s.u\\Z');
    }
}
