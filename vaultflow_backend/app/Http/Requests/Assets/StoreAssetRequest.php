<?php

namespace App\Http\Requests\Assets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(['LIQUIDITY', 'INVESTMENT', 'PHYSICAL', 'CRYPTO', 'PIGGY_BANK', 'ALLOCATION'])],
            'tracking_enabled' => ['boolean'],
            'balance' => ['numeric', 'min:0'],
            'interest_config' => ['nullable', 'array'],
            'interest_config.enabled' => ['boolean'],
            'interest_config.annualRate' => ['numeric'],
            'interest_config.isCompound' => ['boolean'],
            'interest_config.frequency' => ['string'],
        ];
    }
}
