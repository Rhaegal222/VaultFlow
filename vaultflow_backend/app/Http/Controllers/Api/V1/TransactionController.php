<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Data\Transactions\TransactionData;
use App\Http\Controllers\Controller;
use App\Http\Middleware\PrivateDocumentResponse;
use App\Http\Requests\Transactions\ImportTransactionsRequest;
use App\Http\Requests\Transactions\StoreTransactionRequest;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Responses\ResultResponse;
use App\Services\TransactionService;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(
        protected TransactionService $service
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/transactions",
     *     tags={"Transactions"},
     *     summary="List all transactions",
     *     @OA\Parameter(name="type", in="query", @OA\Schema(type="string"), description="Filter by INCOME, EXPENSE, TRANSFER, SET"),
     *     @OA\Parameter(name="exclude_transfers", in="query", @OA\Schema(type="boolean"), description="Exclude held, linked, inbound-referenced, declared and flagged legacy transfers; remaining rows are not certified external flows"),
     *     @OA\Response(response=200, description="List of transactions")
     * )
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'type' => ['sometimes', 'nullable', 'in:INCOME,EXPENSE,TRANSFER,SET'],
        ]);
        $transactions = $this->service->getPaginated(
            $request->user(),
            (int) ($validated['limit'] ?? 50),
            $validated['type'] ?? null,
            $request->boolean('exclude_transfers')
        );

        return PrivateDocumentResponse::protect(new ResultResponse($transactions, 'Transactions retrieved successfully'));
    }

    /**
     * @OA\Post(
     *     path="/api/v1/transactions/import",
     *     tags={"Transactions"},
     *     summary="Batch-import transactions (e.g. from a parsed CSV bank export)",
     *     description="Atomically persists legacy transactions and applies the configured exact reciprocal unique matching policy. An optional operation_id UUID enables same-command retry without new rows. Replays return current owned rows and the historical matched_count; flags are not canonical evidence.",
     *     @OA\Response(response=201, description="Transactions imported, with matched_count of internal-transfer legs flagged"),
     *     @OA\Response(response=200, description="Existing operation receipt replayed")
     * )
     */
    public function import(ImportTransactionsRequest $request)
    {
        $result = $this->service->importAuthenticatedBatch($request->user(), $request->toDtos(),
            $request->validated('operation_id'), $request->bearerToken() ?? '');

        return new ResultResponse($result, $result['replayed'] ? 'Import receipt replayed' : 'Transactions imported successfully', $result['replayed'] ? 200 : 201);
    }

    /**
     * @OA\Post(
     *     path="/api/v1/transactions",
     *     tags={"Transactions"},
     *     summary="Create new transaction",
     *     @OA\Response(response=201, description="Transaction created")
     * )
     */
    public function store(StoreTransactionRequest $request)
    {
        $data = TransactionData::from($request->validated());

        $transaction = $this->service->create($request->user(), $data);

        return new ResultResponse($transaction, 'Transaction created successfully', 201);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/transactions/{id}",
     *     tags={"Transactions"},
     *     summary="Get transaction details",
     *     @OA\Response(response=200, description="Transaction details")
     * )
     */
    public function show(Request $request, Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        return new ResultResponse($this->service->detail($request->user(), $transaction->id), 'Transaction retrieved successfully');
    }

    /**
     * @OA\Put(
     *     path="/api/v1/transactions/{id}",
     *     tags={"Transactions"},
     *     summary="Update transaction",
     *     @OA\Response(response=200, description="Transaction updated")
     * )
     */
    public function update(UpdateTransactionRequest $request, Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        // Creation DTO defaults must not overwrite omitted legacy evidence.
        $updatedTransaction = $this->service->updatePartial($transaction, $request->validated());

        return new ResultResponse($updatedTransaction, 'Transaction updated successfully');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/transactions/{id}",
     *     tags={"Transactions"},
     *     summary="Delete transaction",
     *     @OA\Response(response=200, description="Transaction deleted")
     * )
     */
    public function destroy(Transaction $transaction)
    {
        $this->authorize('delete', $transaction);

        $this->service->delete($transaction);

        return new ResultResponse(null, 'Transaction deleted successfully');
    }
}
