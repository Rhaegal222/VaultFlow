<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Payslips\PayslipImportReceipt;
use App\Models\Payslip;
use App\Models\User;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

final class PayslipImportReceiptTest extends TestCase
{
    public function test_projection_rejects_foreign_or_malformed_producer_result(): void
    {
        $owner = new User();
        $owner->forceFill(['id' => 123]);
        $owner->exists = true;
        $document = (string) Str::uuid();
        $payslip = new Payslip();
        $payslip->forceFill(['id' => (string) Str::uuid(), 'user_id' => 124,
            'financial_document_id' => $document, 'document_extraction_id' => (string) Str::uuid()]);
        $payslip->exists = true;

        foreach ([
            ['user_id' => 124],
            ['user_id' => 123, 'financial_document_id' => (string) Str::uuid()],
            ['user_id' => 123, 'financial_document_id' => $document, 'document_extraction_id' => null],
        ] as $invalid) {
            $payslip->forceFill($invalid);
            try {
                PayslipImportReceipt::fromImported($owner, $document, 1, $payslip);
                $this->fail('Invalid producer result must not yield an import receipt.');
            } catch (LogicException $exception) {
                $this->assertSame('Invalid payslip import receipt.', $exception->getMessage());
            }
        }
    }

    public function test_projection_does_not_export_unlisted_model_attributes(): void
    {
        $owner = new User();
        $owner->forceFill(['id' => 123]);
        $owner->exists = true;
        $document = (string) Str::uuid();
        $payslip = new Payslip();
        $payslip->forceFill(['id' => (string) Str::uuid(), 'user_id' => 123,
            'financial_document_id' => $document, 'document_extraction_id' => (string) Str::uuid(),
            'net_amount' => '19.00', 'raw_extracted_json' => ['synthetic' => true],
            'source_file_name' => 'synthetic.txt']);
        $payslip->exists = true;
        $receipt = PayslipImportReceipt::fromImported($owner, $document, 2, $payslip)->toArray();

        $this->assertSame('payslip_import_receipt_v1', $receipt['contract']);
        $this->assertSame(2, $receipt['revision']);
        $this->assertSame('imported', $receipt['import_status']);
        $this->assertFalse($receipt['posting_authority']);
        $this->assertSame('19.00', $receipt['net_amount']);
        foreach (['user_id', 'raw_extracted_json', 'source_file_name'] as $field) {
            $this->assertArrayNotHasKey($field, $receipt);
        }
    }
}
