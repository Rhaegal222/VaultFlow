<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use App\Models\User;
use App\Services\Reconciliation\PublicFxEvidenceComparison;
use App\Services\Reconciliation\PublicFxComparisonReceipt;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Str;
use InvalidArgumentException;

/** Internal civil-date comparison only. No entitlement, binding or posting authority. */
final class PublicFxComparisonAdapter
{
    public function __construct(private readonly FxRateCandidateRepository $repository = new FxRateCandidateRepository()) {}

    public function selection(string $provider, string $version, string $base, string $quote,
        string $referenceOn, string $effectiveOn, DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff, int $maxAgeDays, string $expectedCaptureId): array
    {
        FxReferenceDate::validate($effectiveOn);
        if (! Str::isUuid($expectedCaptureId)
            || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $provider)
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $version)) {
            throw new InvalidArgumentException('Invalid public FX comparison scope.');
        }
        // UTC midnight encodes the query day only, never candidate effective_at.
        $request = new FxRateRequest($base, $quote, 'historical',
            new DateTimeImmutable($effectiveOn, new DateTimeZone('UTC')), $knowledgeCutoff, $referenceOn);
        $selected = $this->repository->selectAt($provider, $version, $request, $recordedCutoff, $maxAgeDays);
        if (in_array($selected->status, ['missing', 'ambiguous', 'invalidated'], true)) {
            return ['status' => $selected->status, 'candidate' => null];
        }
        $stored = $selected->candidate;
        if (! in_array($selected->status, ['fresh', 'stale'], true) || $stored === null
            || $stored->captureId !== strtolower($expectedCaptureId)) {
            // Equal-valued representative is not permission to substitute a capture.
            return ['status' => 'unavailable', 'candidate' => null];
        }
        $rate = $stored->rate;
        return ['status' => $selected->status, 'candidate' => [
            'capture_id' => $stored->captureId, 'provider_id' => $rate->provider,
            'provider_version' => $rate->providerVersion, 'manifest_fingerprint' => $stored->manifestFingerprint,
            'response_digest' => $rate->responseDigest, 'base_currency' => $rate->baseCurrency,
            'quote_currency' => $rate->quoteCurrency, 'rate' => $rate->rate,
            'reference_on' => $rate->referenceOn, 'delivery' => $stored->delivery,
            'effective_at' => null, 'provider_at' => $this->instant($rate->providerAt),
            'published_at' => $this->instant($rate->publishedAt), 'acquired_at' => $this->instant($rate->acquiredAt),
            'known_at' => $this->instant($rate->knownAt), 'recorded_at' => $this->instant($stored->recordedAt),
        ]];
    }

    public function inspect(User $owner, string $assetId, string $provider, string $version,
        string $base, string $quote, string $referenceOn, string $effectiveOn,
        DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff,
        int $maxAgeDays, string $ownedRevisionId, string $expectedCaptureId): array
    {
        abort_unless(\App\Models\Asset::query()->where('user_id', $owner->getKey())->whereKey($assetId)->exists(), 404);
        $selection = $this->selection($provider, $version, $base, $quote, $referenceOn, $effectiveOn,
            $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $expectedCaptureId);
        return (new PublicFxEvidenceComparison())->inspect($owner, $assetId, $base, $quote, $referenceOn,
            $effectiveOn, $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $ownedRevisionId, $expectedCaptureId, $selection);
    }

    /** Persist held evidence; a committed command never invokes the repository selector again. */
    public function record(User $owner, string $commandId, string $assetId, string $provider, string $version,
        string $base, string $quote, string $referenceOn, string $effectiveOn,
        DateTimeImmutable $knowledgeCutoff, DateTimeImmutable $recordedCutoff,
        int $maxAgeDays, string $ownedRevisionId, string $expectedCaptureId): array
    {
        return (new PublicFxComparisonReceipt())->recordFromSelection(
            $owner, $commandId, $assetId, $base, $quote, $referenceOn, $effectiveOn,
            $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $ownedRevisionId, $expectedCaptureId,
            $provider, $version, fn (): array => $this->selection($provider, $version, $base, $quote,
                $referenceOn, $effectiveOn, $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $expectedCaptureId)
        );
    }

    private function instant(?DateTimeImmutable $value): ?string
    {
        return $value?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
    }
}
