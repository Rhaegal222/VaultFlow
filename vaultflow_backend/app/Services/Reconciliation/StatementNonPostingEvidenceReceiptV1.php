<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * D29-C candidate canonical receipt syntax only.
 *
 * No eligible production source class, trusted issuer, persistence, source
 * authentication, or accounting authorization is implemented by this class.
 * A matching digest is not a classification or disposition grant.
 */
final class StatementNonPostingEvidenceReceiptV1
{
    private const IDS = [
        'receipt_id', 'command_id', 'asset_id', 'document_id', 'extraction_id',
        'document_review_id', 'import_id', 'row_id', 'revision_review_id', 'evidence_id',
    ];

    private const DIGESTS = [
        'source_item_digest', 'extraction_payload_digest', 'document_review_digest',
        'import_payload_digest', 'revision_review_digest',
    ];

    private const FIELDS = [
        'version', 'receipt_id', 'command_id', 'owner_id', 'asset_id', 'document_id',
        'extraction_id', 'revision', 'document_review_id', 'import_id', 'row_id',
        'revision_review_id', 'source_page', 'source_row', 'source_item_digest',
        'extraction_payload_digest', 'document_review_digest', 'import_payload_digest',
        'revision_review_digest', 'parser_id', 'parser_version', 'schema_version',
        'classification_basis', 'evidence_id', 'reviewer_id', 'reason', 'recorded_at',
    ];

    public static function canonical(array $receipt): array
    {
        if (count($receipt) !== count(self::FIELDS)) {
            self::fail();
        }
        foreach (self::FIELDS as $field) {
            if (! array_key_exists($field, $receipt)) {
                self::fail();
            }
        }
        if ($receipt['version'] !== 1 || $receipt['classification_basis'] !== 'supplemental_source_information') {
            self::fail();
        }
        foreach (self::IDS as $field) {
            if (! is_string($receipt[$field])
                || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D', $receipt[$field])
                || $receipt[$field] === '00000000-0000-0000-0000-000000000000') {
                self::fail();
            }
        }
        foreach (self::DIGESTS as $field) {
            if (! is_string($receipt[$field]) || ! preg_match('/^[0-9a-f]{64}$/D', $receipt[$field])) {
                self::fail();
            }
        }
        foreach (['owner_id', 'reviewer_id', 'revision', 'source_page', 'source_row'] as $field) {
            if (! is_int($receipt[$field]) || $receipt[$field] < 1) {
                self::fail();
            }
        }
        foreach (['parser_id', 'parser_version', 'schema_version'] as $field) {
            if (! is_string($receipt[$field]) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/D', $receipt[$field])) {
                self::fail();
            }
        }
        $reason = $receipt['reason'];
        if (! is_string($reason) || strlen($reason) > 4000 || trim($reason) === ''
            || preg_match('/[\x00-\x1f\x7f]/', $reason)
            || ($characters = preg_match_all('/./us', $reason)) === false || $characters > 1000) {
            self::fail();
        }
        $timestamp = $receipt['recorded_at'];
        if (! is_string($timestamp) || ! preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}\.[0-9]{6}Z$/D', $timestamp)
            || str_starts_with($timestamp, '0000-')) {
            self::fail();
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u\Z', $timestamp, new DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d\TH:i:s.u\Z') !== $timestamp) {
            self::fail();
        }

        $ordered = [];
        foreach (self::FIELDS as $field) {
            $ordered[$field] = $field === 'reason' ? trim($reason) : $receipt[$field];
        }
        return $ordered;
    }

    /** Domain-separated format; never changes the historical V1/V2 command hashes. */
    public static function digest(array $receipt): string
    {
        return hash('sha256', json_encode([1, 'statement_nonposting_evidence_receipt', self::canonical($receipt)],
            JSON_THROW_ON_ERROR));
    }

    /** Candidate reference for a future, separately reviewed versioned intent. */
    public static function reference(array $receipt): array
    {
        $canonical = self::canonical($receipt);
        return ['row_id' => $canonical['row_id'], 'receipt_id' => $canonical['receipt_id'],
            'receipt_digest' => self::digest($canonical)];
    }

    private static function fail(): never
    {
        throw new InvalidArgumentException('Invalid affirmative nonposting receipt syntax.');
    }
}
