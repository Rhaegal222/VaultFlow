<?php

namespace App\Http\Requests\Auth;

use App\Data\Auth\TwoFactorData;
use Illuminate\Foundation\Http\FormRequest;

class TwoFactorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => 'required|string|size:6',
        ];
    }

    public function toDto(): TwoFactorData
    {
        return TwoFactorData::from($this->validated());
    }
}
