<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Internal proposal only: compare an explicit public civil-date candidate
 * with existing owned declared evidence. Never create or qualify a revision. */
final class PublicFxEvidenceComparison
{
    public const VERSION = 'public_fx_comparison_v1';

    /** Candidate is a supplied P4 adapter envelope, not authenticated transport.
     * The adapter is intentionally not wired until the cross-package contract is reviewed.
     */
    public function inspect(User $owner, string $assetId, string $base, string $quote, string $referenceOn,
        string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff,
        int $maxAgeDays, string $ownedRevisionId, string $expectedCaptureId, array $selection): array
    {
        abort_unless(Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->exists(), 404);
        $reference = DateRange::date($referenceOn);
        $effective = DateRange::date($effectiveCutoff);
        if ($reference > $effective || $base === $quote || ! preg_match('/^[A-Z]{3}$/D', $base)
            || ! preg_match('/^[A-Z]{3}$/D', $quote) || ! Str::isUuid($ownedRevisionId)
            || ! Str::isUuid($expectedCaptureId) || $maxAgeDays < 0 || $maxAgeDays > 36500) {
            $this->fail();
        }
        $status = $selection['status'] ?? null;
        if (! in_array($status, ['fresh', 'stale', 'missing', 'ambiguous', 'invalidated', 'unavailable'], true)) {
            $this->fail();
        }
        $result = ['contract' => self::VERSION, 'asset_id' => $assetId,
            'base_currency' => $base, 'quote_currency' => $quote, 'reference_on' => $referenceOn,
            'effective_cutoff' => $effectiveCutoff, 'knowledge_cutoff' => $this->instant($knowledgeCutoff),
            'recorded_cutoff' => $this->instant($recordedCutoff), 'max_age_days' => $maxAgeDays,
            'requested_capture_id' => strtolower($expectedCaptureId), 'owned_revision' => null,
            'public_reference' => null, 'status' => 'held', 'blocker' => null,
            'candidate_selection_status' => $status, 'comparison' => null,
            'provenance_verified' => false, 'entitlement_verified' => false, 'binding_authority' => false,
            'qualified' => false, 'posting_authority' => false, 'statutory_authority' => false,
            'execution_authority' => false];
        $candidate = $selection['candidate'] ?? null;
        if (in_array($status, ['missing', 'ambiguous', 'invalidated', 'unavailable'], true)) {
            if ($candidate !== null) {
                $this->fail();
            }
            $result['blocker'] = 'public_reference_'.$status;
            return $result;
        }
        if (! is_array($candidate)) {
            $this->fail();
        }
        // Require an explicit civil date, not an instant projected into a date.
        foreach (['effective_at', 'published_at', 'provider_at', 'response_digest'] as $nullable) {
            if (! array_key_exists($nullable, $candidate)) {
                $this->fail();
            }
        }
        if (($candidate['capture_id'] ?? null) !== strtolower($expectedCaptureId)
            || ($candidate['base_currency'] ?? null) !== $base || ($candidate['quote_currency'] ?? null) !== $quote
            || ($candidate['reference_on'] ?? null) !== $referenceOn || $candidate['effective_at'] !== null
            || ($candidate['delivery'] ?? null) !== 'historical'
            || ! is_string($candidate['provider_id'] ?? null) || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $candidate['provider_id'])
            || ! is_string($candidate['provider_version'] ?? null) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $candidate['provider_version'])
            || ! is_string($candidate['manifest_fingerprint'] ?? null) || ! preg_match('/^[a-f0-9]{64}$/D', $candidate['manifest_fingerprint'])
            || ($candidate['response_digest'] !== null && (! is_string($candidate['response_digest'])
                || ! preg_match('/^[a-f0-9]{64}$/D', $candidate['response_digest'])))) {
            $this->fail();
        }
        $rate = $this->decimal($candidate['rate'] ?? null);
        $acquired = $this->parseInstant($candidate['acquired_at'] ?? null);
        $known = $this->parseInstant($candidate['known_at'] ?? null);
        $recorded = $this->parseInstant($candidate['recorded_at'] ?? null);
        $published = $candidate['published_at'] === null ? null : $this->parseInstant($candidate['published_at']);
        $providerAt = $candidate['provider_at'] === null ? null : $this->parseInstant($candidate['provider_at']);
        if ($acquired > $known || $known > $recorded || ($published !== null && $published > $acquired)
            || ($providerAt !== null && $providerAt > $acquired)
            || $referenceOn > $acquired->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d')) {
            $this->fail();
        }
        if ($known > $knowledgeCutoff || $recorded > $recordedCutoff) {
            $result['blocker'] = 'public_reference_outside_cutoff';
            return $result;
        }
        $age = $reference->diff($effective)->days;
        $result['public_reference'] = [
            'capture_id' => $candidate['capture_id'], 'provider_id' => $candidate['provider_id'],
            'provider_version' => $candidate['provider_version'], 'manifest_fingerprint' => $candidate['manifest_fingerprint'],
            'response_digest' => $candidate['response_digest'], 'rate' => $rate, 'reference_on' => $referenceOn,
            'effective_at' => null, 'published_at' => $published === null ? null : $this->instant($published),
            'provider_at' => $providerAt === null ? null : $this->instant($providerAt),
            'acquired_at' => $this->instant($acquired), 'known_at' => $this->instant($known),
            'recorded_at' => $this->instant($recorded), 'age_days' => $age,
            'basis' => 'supplied_public_reference_metadata',
        ];
        if ($status === 'stale' || $age > $maxAgeDays) {
            $result['blocker'] = 'public_reference_stale';
            return $result;
        }
        $owned = (new FxEvidenceRegistry())->resolve($owner, $base, $quote, $ownedRevisionId,
            $effectiveCutoff, $knowledgeCutoff, $maxAgeDays);
        if ($owned === null || $owned['state'] !== 'recorded' || $owned['rate'] === null
            || $owned['effective_on'] !== $referenceOn || $owned['freshness'] !== 'fresh'
            || $owned['evidence_integrity'] !== 'authenticated_revision_binding') {
            $result['blocker'] = 'owned_revision_unavailable';
            return $result;
        }
        $result['owned_revision'] = ['revision_id' => $owned['revision_id'], 'source_id' => $owned['source_id'],
            'version' => $owned['version'], 'rate' => $owned['rate'], 'effective_on' => $owned['effective_on'],
            'known_at' => $owned['known_at'], 'provenance' => 'declared', 'verified_at' => null];
        $result['comparison'] = $this->decimal($owned['rate']) === $rate ? 'equal_declared_rate' : 'different_rate';
        $result['blocker'] = $result['comparison'] === 'different_rate' ? 'rate_conflict' : 'explicit_binding_contract_required';
        return $result;
    }

    private function decimal(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^(0|[1-9][0-9]{0,29})(?:[.]([0-9]{1,18}))?$/D', $value, $m)) {
            $this->fail();
        }
        $fraction = rtrim($m[2] ?? '', '0');
        $normalized = $m[1].($fraction === '' ? '' : '.'.$fraction);
        if ($normalized === '0') {
            $this->fail();
        }
        return $normalized;
    }

    private function parseInstant(mixed $value): DateTimeImmutable
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            $this->fail();
        }
        try {
            $instant = new DateTimeImmutable($value);
            $errors = DateTimeImmutable::getLastErrors();
            if ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) {
                $this->fail();
            }
            return $instant;
        } catch (\Exception) {
            $this->fail();
        }
    }

    private function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['fx' => 'A consistent explicit civil-date FX comparison scope is required.']);
    }
}
