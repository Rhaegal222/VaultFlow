<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use InvalidArgumentException;
use JsonException;

/**
 * Internal encrypted storage codec only. No database access, issuer trust,
 * source authentication, eligibility, or authority. A caller must separately
 * authenticate the receipt's full current scope and evidence before storage.
 */
final class StatementNonPostingEvidenceEnvelopeV1
{
    private const LIMIT = 32768;
    private const INDEX = ['id', 'user_id', 'command_id', 'row_id', 'receipt_digest', 'encrypted_evidence'];

    public function __construct(private readonly Encrypter $encrypter) {}

    /** Minimal storage representation; all rationale and source pins are encrypted. */
    public function seal(array $receipt): array
    {
        $canonical = StatementNonPostingEvidenceReceiptV1::canonical($receipt);
        $plain = json_encode($canonical, JSON_THROW_ON_ERROR);
        $cipher = $this->encrypter->encryptString($plain);
        if (strlen($cipher) > self::LIMIT) {
            $this->fail();
        }

        return [
            'id' => $canonical['receipt_id'],
            'user_id' => $canonical['owner_id'],
            'command_id' => $canonical['command_id'],
            'row_id' => $canonical['row_id'],
            'receipt_digest' => StatementNonPostingEvidenceReceiptV1::digest($canonical),
            'encrypted_evidence' => $cipher,
        ];
    }

    /**
     * Authenticate historical bytes and their exact immutable index.
     * Return canonical internal evidence, not current admissibility.
     * Storage adapters must use the exact six typed fields, scoped to owner.
     */
    public function open(array $stored, int $expectedOwner): array
    {
        if ($expectedOwner < 1 || count($stored) !== count(self::INDEX)) {
            $this->fail();
        }
        foreach (self::INDEX as $key) {
            if (! array_key_exists($key, $stored)) {
                $this->fail();
            }
        }
        if ($stored['user_id'] !== $expectedOwner
            || ! is_string($stored['encrypted_evidence']) || $stored['encrypted_evidence'] === ''
            || strlen($stored['encrypted_evidence']) > self::LIMIT
            || ! is_string($stored['receipt_digest'])
            || ! preg_match('/^[0-9a-f]{64}$/D', $stored['receipt_digest'])) {
            $this->fail();
        }
        try {
            $plain = $this->encrypter->decryptString($stored['encrypted_evidence']);
            $decoded = json_decode($plain, true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                $this->fail();
            }
            $canonical = StatementNonPostingEvidenceReceiptV1::canonical($decoded);
            // Reject noncanonical JSON (including duplicate keys, alternate
            // ordering, extra whitespace or differently encoded strings).
            if ($plain !== json_encode($canonical, JSON_THROW_ON_ERROR)
                || $canonical['owner_id'] !== $expectedOwner
                || $canonical['receipt_id'] !== $stored['id']
                || $canonical['command_id'] !== $stored['command_id']
                || $canonical['row_id'] !== $stored['row_id']
                || ! hash_equals($stored['receipt_digest'], StatementNonPostingEvidenceReceiptV1::digest($canonical))) {
                $this->fail();
            }
        } catch (DecryptException|JsonException|InvalidArgumentException) {
            $this->fail();
        }

        return $canonical;
    }

    private function fail(): never
    {
        throw new InvalidArgumentException('Invalid nonposting evidence storage envelope.');
    }
}
