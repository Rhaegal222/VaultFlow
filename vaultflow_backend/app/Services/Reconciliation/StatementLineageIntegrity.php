<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use JsonException;

/** Authenticate the original review and require exact equality of its relational index. */
final class StatementLineageIntegrity
{
    /** @param array<string, string|null> $index */
    public function matches(string $encrypted, string $digest, array $index): bool
    {
        try {
            $plain = Crypt::decryptString($encrypted);
            if (! hash_equals($digest, hash('sha256', $plain))) {
                return false;
            }
            $payload = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return false;
        }
        if (! is_array($payload) || ! is_array($payload['mapping'] ?? null)
            || ! is_string($payload['reason'] ?? null) || trim($payload['reason']) === ''
            || mb_strlen($payload['reason']) > 1000 || count($index) > 10000) {
            return false;
        }
        $mapping = $payload['mapping'];
        $targets = [];
        foreach ($mapping as $source => $target) {
            if (! is_string($source) || ! Str::isUuid($source)
                || ($target !== null && (! is_string($target) || ! Str::isUuid($target)
                    || $source === $target || isset($targets[$target])))) {
                return false;
            }
            if ($target !== null) {
                $targets[$target] = true;
            }
        }
        ksort($mapping, SORT_STRING);
        ksort($index, SORT_STRING);
        return $mapping === $index;
    }
}
