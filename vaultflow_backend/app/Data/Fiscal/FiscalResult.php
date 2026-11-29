<?php

declare(strict_types=1);

namespace App\Data\Fiscal;

use App\Data\Reconciliation\MinorAmount;
use DateTimeImmutable;
use InvalidArgumentException;

final readonly class FiscalResult
{
    public const ALGORITHM_VERSION = 'progressive-bps-half-even-v1';

    public FiscalCostAssessment $costAssessment;
    /** @var list<string> */
    public array $candidateRuleFingerprints;

    /** @param list<string> $limitations */
    public function __construct(
        public FiscalQuote $quote,
        public FiscalStatus $status,
        public ?MinorAmount $tax,
        public ?string $ruleId,
        public ?string $ruleVersion,
        public ?string $sourceReference,
        public array $limitations,
        ?array $requiredCostKeys = null,
        public ?string $ruleFingerprint = null,
        public ?string $sourceDigest = null,
        array $candidateRuleFingerprints = [],
        public ?DateTimeImmutable $reviewUntil = null,
        public ?FiscalRuleInvalidation $invalidation = null,
    ) {
        if (($reviewUntil !== null && $ruleFingerprint === null)
            || ($invalidation !== null && ($invalidation->ruleFingerprint !== $ruleFingerprint || $invalidation->knownAt > $quote->knownAt))
            || ($status === FiscalStatus::Estimated && ($invalidation !== null || ($reviewUntil !== null && $quote->knownAt >= $reviewUntil)))) {
            throw new InvalidArgumentException('Inconsistent fiscal temporal result.');
        }
        if (! array_is_list($candidateRuleFingerprints) || count($candidateRuleFingerprints) > 1024) {
            throw new InvalidArgumentException('Invalid fiscal candidate references.');
        }
        foreach ($candidateRuleFingerprints as $fingerprint) {
            if (! is_string($fingerprint) || ! preg_match('/^[a-f0-9]{64}$/D', $fingerprint)) {
                throw new InvalidArgumentException('Invalid fiscal candidate fingerprint.');
            }
        }
        sort($candidateRuleFingerprints, SORT_STRING);
        if (count(array_unique($candidateRuleFingerprints)) !== count($candidateRuleFingerprints)) {
            throw new InvalidArgumentException('Duplicate fiscal candidate fingerprint.');
        }
        $this->candidateRuleFingerprints = $candidateRuleFingerprints;
        $selected = $ruleId !== null || $ruleVersion !== null || $sourceReference !== null;
        if (($selected && ($ruleId === null || $ruleVersion === null || $sourceReference === null || $ruleFingerprint === null))
            || (! $selected && ($ruleFingerprint !== null || $sourceDigest !== null))
            || ($ruleFingerprint !== null && (! preg_match('/^[a-f0-9]{64}$/D', $ruleFingerprint) || $candidateRuleFingerprints !== [$ruleFingerprint]))
            || ($sourceDigest !== null && ! preg_match('/^[a-f0-9]{64}$/D', $sourceDigest))) {
            throw new InvalidArgumentException('Inconsistent fiscal rule provenance.');
        }
        if (! array_is_list($limitations) || count($limitations) > 64) {
            throw new InvalidArgumentException('Invalid fiscal limitations.');
        }
        foreach ($limitations as $limitation) {
            if (! is_string($limitation) || ! preg_match('/^[a-z][a-z0-9_]{0,127}$/D', $limitation)) {
                throw new InvalidArgumentException('Invalid fiscal limitation.');
            }
        }
        $this->costAssessment = FiscalCostAssessment::assess($quote, $requiredCostKeys);
        if ($status === FiscalStatus::Verified) {
            throw new InvalidArgumentException('Verified fiscal production is not supported by this candidate contract.');
        }
        if (($status === FiscalStatus::Estimated) !== ($tax !== null)
            || ($tax !== null && ($tax->minor < 0 || $tax->currency !== $quote->currency || $tax->scale !== $quote->scale))) {
            throw new InvalidArgumentException('Inconsistent fiscal result.');
        }
        if ($tax !== null && ($ruleId === null || $ruleVersion === null || $sourceReference === null)) {
            throw new InvalidArgumentException('Estimated result requires rule provenance.');
        }
    }

    public function fingerprint(): string
    {
        $limitations = $this->limitations;
        sort($limitations, SORT_STRING);

        return FiscalFingerprint::digest('result', [
            FiscalQuote::CONTRACT_VERSION, self::ALGORITHM_VERSION, $this->quote->fingerprint(),
            $this->status->value, FiscalFingerprint::money($this->tax),
            $this->ruleId, $this->ruleVersion, $this->sourceReference, $this->sourceDigest,
            $this->ruleFingerprint, $this->candidateRuleFingerprints,
            $this->reviewUntil === null ? null : FiscalFingerprint::instant($this->reviewUntil),
            $this->invalidation?->fingerprint(),
            $this->costAssessment->requiredKeys, $this->costAssessment->missingKeys,
            $this->costAssessment->unknownKeys, $this->costAssessment->status, $limitations,
            $this->usableForQualification(),
        ]);
    }

    /** Candidate v1 never qualifies: verification and consumer integration remain separate gates. */
    public function usableForQualification(): bool
    {
        return false;
    }
}
