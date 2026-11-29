<?php

declare(strict_types=1);

namespace App\Http\Requests\Reconciliation;

use Illuminate\Foundation\Http\FormRequest;

final class StatementCoverageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tokenCan('*') === true;
    }

    public function rules(): array
    {
        return [
            'start' => ['required', 'date_format:Y-m-d', 'regex:/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D'],
            'end' => ['required', 'date_format:Y-m-d', 'after_or_equal:start', 'regex:/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D'],
        ];
    }
}
