<?php

namespace App\Http\Requests;

use App\Data\CarExpenseData;
use Illuminate\Foundation\Http\FormRequest;

class StoreCarExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy will handle specific auth
    }

    public function rules(): array
    {
        return [
            'type' => 'required|string|in:fixed,unexpected',
            'amount' => 'required|numeric|min:0.01|max:99999999.99|decimal:0,2',
            'description' => 'required|string|max:255',
            'date' => 'required|date',
        ];
    }

    public function toDto(): CarExpenseData
    {
        return CarExpenseData::from($this->validated());
    }
}
