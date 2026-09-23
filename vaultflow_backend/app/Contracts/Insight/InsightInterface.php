<?php

declare(strict_types=1);

namespace App\Contracts\Insight;

use App\Models\FinancialInsight;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * Data-access contract for the Insight module (see App\Repositories\Insight\InsightRepository).
 * Covers both the FinancialInsight feed itself and the read of digest-eligible
 * recipients (App\Models\User) needed by the weekly digest — kept here rather than
 * split into a second contract because both operations exist solely to serve the
 * Insight digest feature, not general user management.
 */
interface InsightInterface
{
    /**
     * @return Collection<int, FinancialInsight>
     */
    public function list(?string $category, int $limit): Collection;

    public function existsByUrlHash(string $hash): bool;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): FinancialInsight;

    /**
     * @return Collection<int, FinancialInsight>
     */
    public function recentlyCreatedSince(Carbon $since): Collection;

    /**
     * Chunk through users opted into the insights digest.
     *
     * @param  Closure(\Illuminate\Database\Eloquent\Collection<int, \App\Models\User>): void  $callback
     */
    public function chunkDigestRecipients(int $size, Closure $callback): void;
}
