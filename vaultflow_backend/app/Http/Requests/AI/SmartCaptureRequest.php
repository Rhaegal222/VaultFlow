<?php

namespace App\Http\Requests\AI;

use Illuminate\Foundation\Http\FormRequest;

class SmartCaptureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'authorize_ai_processing' => ['required', 'accepted'],
            'text' => ['required', 'string', 'min:3', 'max:500'],
            'language' => ['sometimes', 'string', 'in:it,en'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.required' => 'Il testo della transazione è obbligatorio.',
            'text.min' => 'Il testo deve contenere almeno 3 caratteri.',
            'text.max' => 'Il testo non può superare 500 caratteri.',
        ];
    }
}
