<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\LabelledCorrectionValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class LabelledCorrectionValidatorTest extends TestCase
{
    public function test_ocr_loan_requires_explicit_confirmation_of_present_fields(): void
    {
        $payload = ['type' => 'loan_document', 'ocr_used' => true, 'warnings' => ['manual_review_required'],
            'fields' => ['principal_minor' => 100000, 'installment_minor' => 10000, 'duration_months' => 12, 'nominal_rate_bps' => 350]];
        $this->assertSame($payload['fields'], (new LabelledCorrectionValidator())->validate($payload, $payload['fields']));
        $this->expectException(ValidationException::class);
        (new LabelledCorrectionValidator())->validate($payload, ['principal_minor' => 100000]);
    }

    public function test_tax_year_requires_integer_and_valid_range(): void
    {
        $payload = ['type' => 'tax_certificate', 'warnings' => ['tax_year_missing_or_ambiguous'], 'fields' => ['tax_year' => null, 'employment_income_minor' => 100000]];
        $this->assertSame(2035, (new LabelledCorrectionValidator())->validate($payload, ['tax_year' => 2035])['tax_year']);
        $this->expectException(ValidationException::class);
        (new LabelledCorrectionValidator())->validate($payload, ['tax_year' => '2035']);
    }
}
