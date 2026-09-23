<?php

namespace App\Http\Controllers\Api\V1;

use App\Data\Transactions\TransactionData;
use App\Http\Controllers\Controller;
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
     *     @OA\Parameter(name="exclude_transfers", in="query", @OA\Schema(type="boolean"), description="Exclude transactions auto-matched as internal transfers between the user's own accounts"),
     *     @OA\Response(response=200, description="List of transactions")
     * )
     */
    public function index(Request $request)
    {
        $transactions = $this->service->getPaginated(
            $request->user(),
            $request->input('limit', 50),
            $request->input('type'),
            $request->boolean('exclude_transfers')
        );

        return new ResultResponse($transactions, 'Transactions retrieved successfully');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/transactions/import",
     *     tags={"Transactions"},
     *     summary="Batch-import transactions (e.g. from a parsed CSV bank export)",
     *     description="Persists a batch of transactions and runs internal-transfer matching across the user's full unmatched history: when one account shows an outflow and another shows an inflow of the same amount within a few days, both legs are flagged as is_internal_transfer so they can be excluded from income/expense totals.",
     *     @OA\Response(response=201, description="Transactions imported, with matched_count of internal-transfer legs flagged")
     * )
     */
    public function import(ImportTransactionsRequest $request)
    {
        $items = array_map(
            fn (array $row) => TransactionData::from($row),
            $request->validated('transactions')
        );

        $result = $this->service->importBatch($request->user(), $items);

        return new ResultResponse($result, 'Transactions imported successfully', 201);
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
    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        return new ResultResponse($transaction, 'Transaction retrieved successfully');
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

        $data = TransactionData::from($request->validated());

        $updatedTransaction = $this->service->update($transaction, $data);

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
