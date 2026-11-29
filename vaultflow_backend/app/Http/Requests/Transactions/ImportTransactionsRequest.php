<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Data\Transactions\TransactionData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportTransactionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Same per-item shape as StoreTransactionRequest, batched under a
     * `transactions` array (e.g. rows parsed client-side from a CSV bank
     * export). is_internal_transfer / matched_transfer_id are intentionally
     * not accepted here - they are system-managed and set exclusively by
     * TransactionTransferMatchingService after import.
     */
    public function rules(): array
    {
        return [
            'operation_id' => ['sometimes', 'nullable', 'uuid'],
            'transactions' => ['required', 'array', 'list', 'min:1', 'max:1000'],

            'transactions.*.date' => ['required', 'date'],
            'transactions.*.value_date' => ['nullable', 'date'],
            'transactions.*.amount' => ['required', 'numeric', 'min:0'],
            'transactions.*.currency' => ['nullable', 'in:EUR'],
            'transactions.*.type' => ['required', 'string', Rule::in(['INCOME', 'EXPENSE', 'TRANSFER', 'SET'])],
            'transactions.*.description' => ['required', 'string', 'max:255'],
            'transactions.*.category_id' => ['nullable', 'string', 'max:100'],

            'transactions.*.from_asset_id' => ['nullable', 'uuid', Rule::exists('assets', 'id')->where('user_id', $this->user()->id)],
            'transactions.*.to_asset_id' => ['nullable', 'uuid', Rule::exists('assets', 'id')->where('user_id', $this->user()->id)],

            'transactions.*.is_reconciled' => ['boolean'],
            'transactions.*.import_source' => ['nullable', 'string'],
            'transactions.*.import_ref' => ['nullable', 'string'],
            'transactions.*.notes' => ['nullable', 'string'],
        ];
    }

    /**
     * Batch equivalent of the single-item toDto() pattern (see
     * StoreCarExpenseRequest): converts every validated row into a
     * TransactionData DTO here, so the controller only ever hands the
     * service layer DTOs, never a raw validated array.
     *
     * @return TransactionData[]
     */
    public function toDtos(): array
    {
        return array_map(
            fn (array $row) => TransactionData::from($row),
            $this->validated('transactions')
        );
    }
}
