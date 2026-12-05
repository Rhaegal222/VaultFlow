<?php
declare(strict_types=1);

namespace App\Services\Documents;

use App\Enums\FinancialDocumentType;
use Illuminate\Validation\ValidationException;

final class LabelledCorrectionValidator
{
    public function validate(array $payload, array $corrections): array
    {
        $type = FinancialDocumentType::from($payload['type']);
        $schema = (new LabelledFinancialDocumentParser($type))->schema();
        if (array_diff(array_keys($corrections), array_keys($schema)) !== []) {
            $this->fail();
        }
        $fields = array_replace($payload['fields'], $corrections);
        foreach ($schema as $field => [, $kind, $required]) {
            $value = $fields[$field] ?? null;
            if ($value === null && ! $required && ! array_key_exists($field, $corrections)) {
                continue;
            }
            if (! $this->valid($kind, $value)) {
                $this->fail();
            }
        }
        if (isset($fields['start_date'], $fields['end_date']) && $fields['start_date'] > $fields['end_date']) {
            $this->fail();
        }
        if ($type === FinancialDocumentType::EmploymentContract && $fields['contract_kind'] === 'fixed_term' && ! isset($fields['end_date'])) {
            $this->fail();
        }
        if ($type === FinancialDocumentType::LoanDocument && ($fields['principal_minor'] <= 0 || $fields['installment_minor'] <= 0)) {
            $this->fail();
        }
        foreach ($payload['warnings'] as $warning) {
            if (in_array($warning, ['manual_review_required', 'invalid_date_range', 'fixed_term_end_date_missing', 'invalid_loan_amount'], true)) {
                continue;
            }
            if (str_ends_with($warning, '_missing_or_ambiguous') &&
                array_key_exists(substr($warning, 0, -strlen('_missing_or_ambiguous')), $corrections)) {
                continue;
            }
            $this->fail();
        }
        if ($payload['ocr_used'] ?? false) {
            foreach ($schema as $field => [, , $required]) {
                if (($required || isset($fields[$field])) && ! array_key_exists($field, $corrections)) {
                    $this->fail();
                }
            }
        }
        return $fields;
    }

    private function valid(string $kind, mixed $value): bool
    {
        return match ($kind) {
            'money' => is_int($value) && $value >= -ExactMoney::MAX_MINOR && $value <= ExactMoney::MAX_MINOR,
            'rate' => is_int($value) && $value >= 0 && $value <= 99999,
            'months' => is_int($value) && $value >= 1 && $value <= 600,
            'year' => is_int($value) && $value >= 1000 && $value <= 9999,
            'text' => is_string($value) && trim($value) !== '' && mb_strlen($value) <= 200,
            'contract' => in_array($value, ['permanent', 'fixed_term', 'apprenticeship'], true),
            'hours' => is_string($value) && preg_match('/^(?:[0-7]?[0-9](?:\.[0-9]{1,2})?|80(?:\.0{1,2})?)$/D', $value) === 1,
            'date' => is_string($value) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value) === 1
                && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4)),
            default => false,
        };
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['corrections' => 'Invalid or unresolved labelled document evidence.']);
    }
}
