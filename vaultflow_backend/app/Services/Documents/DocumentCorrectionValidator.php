<?php
declare(strict_types=1);

namespace App\Services\Documents;

use Illuminate\Validation\ValidationException;

final class DocumentCorrectionValidator
{
    /** Validate a complete administrative date pair or a complete core payroll record.
     * Other document types retain their existing strict confirmation path.
     */
    public function validate(array $payload, array $corrections): array
    {
        $type = $payload['type'];
        if ($type === 'broker_statement' && isset($payload['fields']['custody'])) {
            return (new CustodyReviewValidator())->validate($payload, $corrections);
        }
        if (in_array($type, ['bank_statement', 'broker_statement'], true)) {
            return (new StatementCorrectionValidator())->validate($payload, $corrections);
        }
        if (in_array($type, ['employment_contract', 'tax_certificate', 'tax_document', 'loan_document'], true)) {
            return (new LabelledCorrectionValidator())->validate($payload, $corrections);
        }
        $fields = $payload['fields'];
        $allowed = match ($type) {
            'medical_certificate' => ['absence_start', 'absence_end'],
            'payslip' => ['period', 'employer', 'payment_kind', 'gross_minor', 'net_minor',
                'total_deductions_minor', 'adjustments_minor'],
            default => [],
        };
        if ($allowed === [] || array_diff(array_keys($corrections), $allowed) !== []) {
            $this->fail();
        }
        foreach ($corrections as $key => $value) {
            if ($type === 'medical_certificate') {
                if (! $this->date($value)) { $this->fail(); }
            } elseif (str_ends_with($key, '_minor')) {
                if (! is_int($value) || abs($value) > ExactMoney::MAX_MINOR
                    || ($key !== 'adjustments_minor' && $value < 0)) { $this->fail(); }
            } elseif ($key === 'period') {
                if (! is_string($value) || ! preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $value)) { $this->fail(); }
            } elseif ($key === 'employer') {
                if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 200) { $this->fail(); }
            } elseif (! in_array($value, ['regular', 'thirteenth', 'fourteenth', 'adjustment'], true)) {
                $this->fail();
            }
            $fields[$key] = $value;
        }
        foreach ($type === 'medical_certificate' ? $allowed : ['period', 'employer', 'payment_kind', 'gross_minor', 'net_minor'] as $required) {
            if (! array_key_exists($required, $fields) || $fields[$required] === null) { $this->fail(); }
        }
        if ($type === 'medical_certificate') {
            if (! $this->date($fields['absence_start']) || ! $this->date($fields['absence_end'])
                || $fields['absence_start'] > $fields['absence_end']) { $this->fail(); }
        } elseif (isset($fields['total_deductions_minor'], $fields['adjustments_minor'])) {
            if ($fields['gross_minor'] - $fields['total_deductions_minor'] + $fields['adjustments_minor'] !== $fields['net_minor']) {
                $this->fail();
            }
        }
        foreach ($payload['warnings'] as $warning) {
            if ($warning === 'manual_review_required') { continue; }
            if ($warning === 'invalid_absence_period' && $type === 'medical_certificate') { continue; }
            if ($warning === 'net_mismatch' && $type === 'payslip' && isset($fields['total_deductions_minor'], $fields['adjustments_minor'])) { continue; }
            if (str_ends_with($warning, '_missing_or_ambiguous') &&
                array_key_exists(substr($warning, 0, -strlen('_missing_or_ambiguous')), $corrections)) { continue; }
            $this->fail();
        }
        return $fields;
    }

    private function date(mixed $value): bool
    {
        return is_string($value) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $value)
            && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['corrections' => 'Invalid or unresolved document correction.']);
    }
}
