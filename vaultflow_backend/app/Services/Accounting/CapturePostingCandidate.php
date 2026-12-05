<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/** Non-authoritative mapping of explicit capture fields; never confirms or posts a draft. */
final class CapturePostingCandidate
{
    public function inspect(User $owner, string $draftId, int $revision, array $fields): array
    {
        if (! $this->uuid($draftId) || $revision < 1) {
            $this->fail();
        }
        $keys = array_keys($fields);
        sort($keys, SORT_STRING);
        if ($keys !== ['amount_minor', 'asset_id', 'booked_on', 'currency', 'kind', 'scale']
            || ! $this->uuid($fields['asset_id'])
            || ! is_string($fields['kind']) || ! in_array($fields['kind'], ['deposit', 'withdrawal'], true)
            || ! is_string($fields['booked_on'])
            || ! is_string($fields['currency']) || ! preg_match('/^[A-Z]{3}$/D', $fields['currency'])
            || ! is_int($fields['scale']) || $fields['scale'] < 0 || $fields['scale'] > 18
            || ! is_string($fields['amount_minor']) || ! preg_match('/^[1-9][0-9]{0,18}$/D', $fields['amount_minor'])) {
            $this->fail();
        }
        $maximum = (string) PHP_INT_MAX;
        $amount = $fields['amount_minor'];
        if (strlen($amount) > strlen($maximum)
            || (strlen($amount) === strlen($maximum) && strcmp($amount, $maximum) > 0)) {
            $this->fail();
        }
        try {
            DateRange::date($fields['booked_on']);
        } catch (InvalidArgumentException) {
            $this->fail();
        }
        if ($fields['booked_on'] > gmdate('Y-m-d')) {
            $this->fail();
        }

        // One owner-scoped read. This is not a reservation or a final posting check.
        $ownerId = (int) $owner->getKey();
        $account = DB::table('ledger_accounts as l')
            ->join('assets as a', function ($join): void {
                $join->on('a.id', '=', 'l.asset_id')->on('a.user_id', '=', 'l.user_id');
            })
            ->where('l.user_id', $ownerId)->where('l.asset_id', $fields['asset_id'])
            ->first(['l.currency', 'l.currency_scale']);
        if ($account === null || $account->currency !== $fields['currency']
            || (int) $account->currency_scale !== $fields['scale']) {
            $this->fail();
        }

        $normalized = [
            'kind' => $fields['kind'], 'asset_id' => $fields['asset_id'],
            'amount_minor' => $amount, 'currency' => $fields['currency'],
            'scale' => $fields['scale'], 'booked_on' => $fields['booked_on'],
        ];

        return [
            'contract' => 'capture_posting_candidate_v1', 'draft_id' => $draftId,
            'draft_revision' => $revision, 'fields' => $normalized,
            'candidate_digest' => hash('sha256', json_encode([1, 'capture_posting_candidate', $ownerId,
                $draftId, $revision, $normalized], JSON_THROW_ON_ERROR)),
            'provenance' => 'manual_declaration_candidate',
            'review_verified' => false, 'posting_authority' => false, 'notification_authority' => false,
        ];
    }

    private function uuid(mixed $value): bool
    {
        return is_string($value) && Str::isUuid($value) && strtolower($value) === $value;
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['capture' => 'Complete explicit cash movement and matching owned enrolled account required.']);
    }
}
