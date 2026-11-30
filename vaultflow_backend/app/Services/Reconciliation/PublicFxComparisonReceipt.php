<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Internal historical audit receipt, not a binding or proof of public provenance. */
final class PublicFxComparisonReceipt
{
    private const FLAGS = ['provenance_verified', 'entitlement_verified', 'binding_authority',
        'qualified', 'posting_authority', 'statutory_authority', 'execution_authority'];

    public function record(User $owner, string $commandId, string $assetId, string $base, string $quote,
        string $referenceOn, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff, int $maxAgeDays, string $ownedRevisionId,
        string $expectedCaptureId, array $selection): array
    {
        $request = $this->scope($commandId, $assetId, $base, $quote, $referenceOn, $effectiveCutoff,
            $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $ownedRevisionId, $expectedCaptureId);
        $request['selection'] = $this->selection($selection);
        return $this->persist($owner, strtolower($commandId), $request, $knowledgeCutoff, $recordedCutoff, null);
    }

    /** Internal local repository selection only; callback must be read-only and retry-safe.
     * A committed command is replayed without invoking the selector. */
    public function recordFromSelection(User $owner, string $commandId, string $assetId, string $base, string $quote,
        string $referenceOn, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff, int $maxAgeDays, string $ownedRevisionId,
        string $expectedCaptureId, string $providerId, string $providerVersion, \Closure $select): array
    {
        $request = $this->scope($commandId, $assetId, $base, $quote, $referenceOn, $effectiveCutoff,
            $knowledgeCutoff, $recordedCutoff, $maxAgeDays, $ownedRevisionId, $expectedCaptureId);
        if (! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $providerId)
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $providerVersion)) {
            $this->fail();
        }
        $request['provider_id'] = $providerId;
        $request['provider_version'] = $providerVersion;
        return $this->persist($owner, strtolower($commandId), $request, $knowledgeCutoff, $recordedCutoff, $select);
    }

    private function scope(string $commandId, string $assetId, string $base, string $quote,
        string $referenceOn, string $effectiveCutoff, DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff, int $maxAgeDays, string $ownedRevisionId, string $expectedCaptureId): array
    {
        foreach ([$commandId, $assetId, $ownedRevisionId, $expectedCaptureId] as $id) {
            if (! Str::isUuid($id)) {
                $this->fail();
            }
        }
        return ['asset_id' => strtolower($assetId), 'base_currency' => $base, 'quote_currency' => $quote,
            'reference_on' => $referenceOn, 'effective_cutoff' => $effectiveCutoff,
            'knowledge_cutoff' => $this->instant($knowledgeCutoff), 'recorded_cutoff' => $this->instant($recordedCutoff),
            'max_age_days' => $maxAgeDays, 'owned_revision_id' => strtolower($ownedRevisionId),
            'requested_capture_id' => strtolower($expectedCaptureId)];
    }

    private function persist(User $owner, string $commandId, array $request, DateTimeImmutable $knowledgeCutoff,
        DateTimeImmutable $recordedCutoff, ?\Closure $select): array
    {
        return DB::transaction(function () use ($owner, $commandId, $request, $knowledgeCutoff, $recordedCutoff, $select): array {
            User::query()->whereKey($owner->getKey())->lockForUpdate()->firstOrFail();
            $prior = DB::table('public_fx_comparison_receipts')->where('user_id', $owner->getKey())
                ->where('command_id', $commandId)->first();
            if ($prior !== null) {
                $receipt = $this->decode($prior);
                if ($select === null ? ! hash_equals($prior->request_digest, hash('sha256', $this->encode($request)))
                    : $receipt['request'] !== $request) {
                    $this->fail();
                }
                return $receipt + ['replayed' => true];
            }
            if ($knowledgeCutoff > now() || $recordedCutoff > now()) {
                $this->fail();
            }
            if ($select !== null) {
                abort_unless(Asset::query()->where('user_id', $owner->getKey())->whereKey($request['asset_id'])->exists(), 404);
                if (DateRange::date($request['reference_on']) > DateRange::date($request['effective_cutoff'])
                    || $request['base_currency'] === $request['quote_currency']
                    || ! preg_match('/^[A-Z]{3}$/D', $request['base_currency'])
                    || ! preg_match('/^[A-Z]{3}$/D', $request['quote_currency'])
                    || $request['max_age_days'] < 0 || $request['max_age_days'] > 36500) {
                    $this->fail();
                }
                $selection = $select();
                if (! is_array($selection)) {
                    $this->fail();
                }
                $request['selection'] = $this->selection($selection);
                $candidate = $request['selection']['candidate'];
                if ($candidate !== null && ($candidate['provider_id'] !== $request['provider_id']
                    || $candidate['provider_version'] !== $request['provider_version'])) {
                    $this->fail();
                }
            }
            $digest = hash('sha256', $this->encode($request));
            $result = (new PublicFxEvidenceComparison())->inspect($owner, $request['asset_id'],
                $request['base_currency'], $request['quote_currency'], $request['reference_on'],
                $request['effective_cutoff'], $knowledgeCutoff, $recordedCutoff, $request['max_age_days'],
                $request['owned_revision_id'], $request['requested_capture_id'], $request['selection']);
            $id = (string) Str::uuid();
            $captured = $this->instant(now()->toDateTimeImmutable());
            $payload = ['format_version' => $select === null ? 1 : 2, 'id' => $id, 'user_id' => (int) $owner->getKey(),
                'command_id' => $commandId, 'captured_at' => $captured, 'request' => $request, 'result' => $result];
            $plain = $this->encode($payload);
            DB::table('public_fx_comparison_receipts')->insert(['id' => $id, 'user_id' => $owner->getKey(),
                'asset_id' => $request['asset_id'], 'command_id' => $commandId, 'captured_at' => $captured,
                'request_digest' => $digest, 'evidence_digest' => hash('sha256', $plain),
                'encrypted_evidence' => Crypt::encryptString($plain)]);
            return $this->decode(DB::table('public_fx_comparison_receipts')->where('id', $id)->first()) + ['replayed' => false];
        }, 3);
    }

    public function read(User $owner, string $id): array
    {
        if (! Str::isUuid($id)) {
            $this->fail();
        }
        $row = DB::table('public_fx_comparison_receipts')->where('user_id', $owner->getKey())->where('id', strtolower($id))->first();
        abort_if($row === null, 404);
        return $this->decode($row);
    }

    private function decode(object $row): array
    {
        try {
            $plain = Crypt::decryptString($row->encrypted_evidence);
            $p = json_decode($plain, true, 512, JSON_THROW_ON_ERROR);
            if (! hash_equals($row->evidence_digest, hash('sha256', $plain))
                || ! in_array($p['format_version'] ?? null, [1, 2], true) || ($p['id'] ?? null) !== $row->id
                || ($p['user_id'] ?? null) !== (int) $row->user_id || ($p['command_id'] ?? null) !== $row->command_id
                || ($p['captured_at'] ?? null) !== $this->instant(new DateTimeImmutable($row->captured_at))
                || ($p['request']['asset_id'] ?? null) !== $row->asset_id
                || ! hash_equals($row->request_digest, hash('sha256', $this->encode($p['request'] ?? [])))
                || ($p['result']['contract'] ?? null) !== PublicFxEvidenceComparison::VERSION
                || ($p['result']['status'] ?? null) !== 'held') {
                $this->fail();
            }
            $scope = $p['request'];
            if ($p['format_version'] === 2) {
                if (! is_string($scope['provider_id'] ?? null) || ! is_string($scope['provider_version'] ?? null)
                    || ! preg_match('/^[a-z][a-z0-9_.-]{0,63}$/D', $scope['provider_id'])
                    || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]{0,63}$/D', $scope['provider_version'])) {
                    $this->fail();
                }
                $candidate = $scope['selection']['candidate'] ?? null;
                if ($candidate !== null && (($candidate['provider_id'] ?? null) !== $scope['provider_id']
                    || ($candidate['provider_version'] ?? null) !== $scope['provider_version'])) {
                    $this->fail();
                }
            } elseif (array_key_exists('provider_id', $scope) || array_key_exists('provider_version', $scope)) {
                $this->fail();
            }
            foreach (self::FLAGS as $flag) {
                if (($p['result'][$flag] ?? null) !== false) {
                    $this->fail();
                }
            }
            foreach (['asset_id', 'base_currency', 'quote_currency', 'reference_on', 'effective_cutoff',
                'knowledge_cutoff', 'recorded_cutoff', 'max_age_days', 'requested_capture_id'] as $key) {
                if ($p['result'][$key] !== $p['request'][$key]) {
                    $this->fail();
                }
            }
            if ($p['result']['owned_revision'] !== null
                && $p['result']['owned_revision']['revision_id'] !== $p['request']['owned_revision_id']) {
                $this->fail();
            }
        } catch (DecryptException|\JsonException) {
            $this->fail();
        }
        // Historical replay deliberately does not resolve current P2/P4 selections.
        $request = $p['request'];
        unset($request['selection']);
        return ['id' => $row->id, 'captured_at' => $p['captured_at'], 'basis' => 'original_public_fx_comparison',
            'request' => $request, 'result' => $p['result'], 'current_validity' => null,
            'binding_authority' => false, 'qualified' => false, 'posting_authority' => false];
    }

    /** Only the explicitly specified envelope is retained, no raw provider data. */
    private function selection(array $selection): array
    {
        if (array_diff(array_keys($selection), ['status', 'candidate']) !== []
            || ! is_string($selection['status'] ?? null)) {
            $this->fail();
        }
        $candidate = $selection['candidate'] ?? null;
        if ($candidate !== null) {
            $keys = ['capture_id', 'provider_id', 'provider_version', 'manifest_fingerprint', 'response_digest',
                'base_currency', 'quote_currency', 'rate', 'reference_on', 'delivery', 'effective_at',
                'provider_at', 'published_at', 'acquired_at', 'known_at', 'recorded_at'];
            if (! is_array($candidate) || array_diff(array_keys($candidate), $keys) !== []
                || array_diff($keys, array_keys($candidate)) !== []) {
                $this->fail();
            }
            foreach ($candidate as $value) {
                if ($value !== null && (! is_string($value) || strlen($value) > 128)) {
                    $this->fail();
                }
            }
            ksort($candidate, SORT_STRING);
        }
        return ['status' => $selection['status'], 'candidate' => $candidate];
    }

    private function encode(array $value): string
    {
        $json = json_encode($value, JSON_THROW_ON_ERROR);
        if (strlen($json) > 16000) {
            $this->fail();
        }
        return $json;
    }

    private function instant(DateTimeImmutable $value): string
    {
        return $value->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.uP');
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['fx_receipt' => 'A consistent owned public FX comparison receipt is required.']);
    }
}
