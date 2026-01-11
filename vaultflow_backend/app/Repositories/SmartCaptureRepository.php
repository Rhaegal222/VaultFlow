<?php

namespace App\Repositories;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Repository for SmartCapture AI processing logs.
 */
class SmartCaptureRepository
{
    /**
     * Create a transaction from SmartCapture result.
     */
    public function createTransaction(User $user, array $data): Transaction
    {
        return $user->transactions()->create([
            'amount' => $data['amount'],
            'category' => $data['category'],
            'payment_method' => $data['paymentMethod'] ?? null,
            'date' => $data['date'] ?? now()->toDateString(),
            'description' => $data['description'] ?? null,
            'type' => $data['type'] ?? 'expense',
            'source' => 'smart_capture',
        ]);
    }

    /**
     * Get recent SmartCapture transactions for a user.
     */
    public function getRecentByUser(User $user, int $limit = 10): Collection
    {
        return $user->transactions()
            ->where('source', 'smart_capture')
            ->latest('created_at')
            ->limit($limit)
            ->get();
    }
}
