<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use InvalidArgumentException;

/** LMF-11: exact declared aliases, never inferred merchant identity or authorization. */
final class DeclaredMerchantNormalization
{
    /** Supported subset: printable ASCII and ordinary spaces; no fuzzy matching or digit stripping. */
    public function preview(string $evidenceRef, string $descriptor, string $ruleVersion, array $aliases): array
    {
        $this->reference($evidenceRef);
        $this->reference($ruleVersion);
        $key = $this->normalize($descriptor);
        if (! array_is_list($aliases) || count($aliases) > 500) {
            throw new InvalidArgumentException('Invalid merchant alias scope.');
        }
        $map = [];
        foreach ($aliases as $alias) {
            if (! is_array($alias) || count($alias) !== 2 || ! is_string($alias['descriptor'] ?? null)
                || ! is_string($alias['merchant_ref'] ?? null)) {
                throw new InvalidArgumentException('Invalid merchant alias.');
            }
            $this->reference($alias['merchant_ref']);
            $normalized = $this->normalize($alias['descriptor']);
            // Prefix to retain string identity even for descriptors made solely of digits.
            $index = 'merchant:'.$normalized;
            if (isset($map[$index]) && $map[$index] !== $alias['merchant_ref']) {
                throw new InvalidArgumentException('Conflicting merchant aliases.');
            }
            $map[$index] = $alias['merchant_ref'];
        }
        $merchant = $map['merchant:'.$key] ?? null;

        return [
            'contract' => 'p3_declared_merchant_normalization_v1',
            'evidence_ref' => $evidenceRef,
            'declared_rule_version' => $ruleVersion,
            'status' => $merchant === null ? 'unmapped' : 'declared_alias_candidate',
            'candidate_merchant_ref' => $merchant,
            'verified_merchant_ref' => null,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }

    private function normalize(string $descriptor): string
    {
        if (strlen($descriptor) > 256 || ! preg_match('/^[ -~]+$/D', $descriptor)) {
            throw new InvalidArgumentException('Unsupported merchant descriptor.');
        }
        $key = strtolower(trim($descriptor, ' '));
        if ($key === '') {
            throw new InvalidArgumentException('Empty merchant descriptor.');
        }

        return preg_replace('/ +/', ' ', $key);
    }

    private function reference(string $value): void
    {
        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,63}$/D', $value)) {
            throw new InvalidArgumentException('Invalid merchant reference.');
        }
    }
}
