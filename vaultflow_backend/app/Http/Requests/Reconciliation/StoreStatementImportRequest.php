<?php

declare(strict_types=1);

namespace App\Http\Requests\Reconciliation;

use Illuminate\Foundation\Http\FormRequest;

final class StoreStatementImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->tokenCan('*') === true;
    }

    public function rules(): array
    {
        return [
            'revision' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'asset_id' => ['required', 'uuid'],
        ];
    }
}
