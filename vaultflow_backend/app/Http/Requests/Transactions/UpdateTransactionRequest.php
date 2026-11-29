<?php

namespace App\Http\Requests\Transactions;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date' => ['sometimes', 'date'],
            'value_date' => ['nullable', 'date'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'currency' => ['nullable', 'in:EUR'],
            'type' => ['sometimes', 'string', Rule::in(['INCOME', 'EXPENSE', 'TRANSFER', 'SET'])],
            'description' => ['sometimes', 'string', 'max:255'],
            'category_id' => ['nullable', 'string', 'max:100'],

            'from_asset_id' => ['nullable', 'uuid', Rule::exists('assets', 'id')->where('user_id', $this->user()->id)],
            'to_asset_id' => ['nullable', 'uuid', Rule::exists('assets', 'id')->where('user_id', $this->user()->id)],

            'is_reconciled' => ['boolean'],
            'import_source' => ['nullable', 'string'],
            'import_ref' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
