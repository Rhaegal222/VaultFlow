<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Payslips\PayslipSubmissionReceipt;
use App\Models\FinancialDocument;
use App\Models\User;
use LogicException;
use Tests\TestCase;

final class PayslipSubmissionReceiptTest extends TestCase
{
    private function snapshot(array $overrides = []): array
    {
        $owner = new User;
        $owner->setRawAttributes(['id' => 10]);
        $owner->exists = true;
        $document = new FinancialDocument;
        $document->setRawAttributes(array_replace([
            'id' => 'bcd5504c-7e25-4dca-87b0-78ea8afddad1', 'user_id' => 10,
            'type' => 'unknown', 'status' => 'received', 'revision' => '0',
            'validation_status' => 'unvalidated', 'content_hash' => 'synthetic-only',
        ], $overrides));
        $document->exists = true;

        return [$owner, $document];
    }

    public function test_receipt_is_allowlisted_and_never_grants_import_authority(): void
    {
        foreach (['received', 'pending', 'processing', 'extracted', 'requires_review', 'validated', 'rejected', 'failed'] as $status) {
            [$owner, $document] = $this->snapshot(['status' => $status]);
            $receipt = PayslipSubmissionReceipt::fromDocument($owner, $document)->toArray();
            self::assertSame($status, $receipt['status']);
            self::assertSame(0, $receipt['revision']);
            self::assertSame('not_reported', $receipt['import_status']);
            self::assertFalse($receipt['posting_authority']);
            self::assertSame(['contract', 'id', 'type', 'status', 'revision', 'validation_status',
                'submission_status', 'import_status', 'posting_authority'], array_keys($receipt));
        }
    }

    public function test_malformed_or_foreign_receipt_fails_closed(): void
    {
        foreach ([
            ['user_id' => 20], ['id' => 'invalid'], ['type' => 'unexpected'],
            ['status' => 'imported'], ['validation_status' => 'unexpected'],
            ['revision' => null], ['revision' => -1], ['revision' => '01'],
            ['revision' => '1.0'], ['revision' => '2147483648'], ['revision' => true],
        ] as $overrides) {
            [$owner, $document] = $this->snapshot($overrides);
            try {
                PayslipSubmissionReceipt::fromDocument($owner, $document);
                self::fail('Invalid synthetic receipt accepted.');
            } catch (LogicException $error) {
                self::assertSame('Invalid payslip submission receipt.', $error->getMessage());
            }
        }
    }
}
