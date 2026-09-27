<?php

declare(strict_types=1);

namespace App\Repositories\Insight;

use App\Contracts\Insight\InsightInterface;
use App\Models\FinancialInsight;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class InsightRepository implements InsightInterface
{
    public function list(?string $category, int $limit): Collection
    {
        $query = FinancialInsight::query()->orderByDesc('published_at');

        if ($category !== null) {
            $query->where('category', $category);
        }

        return $query->limit($limit)->get([
            'id', 'source_name', 'source_url', 'title',
            'summary', 'category', 'published_at',
        ]);
    }

    public function existsByUrlHash(string $hash): bool
    {
        return FinancialInsight::where('source_url_hash', $hash)->exists();
    }

    public function create(array $attributes): FinancialInsight
    {
        return FinancialInsight::create($attributes);
    }

    public function recentlyCreatedSince(Carbon $since): Collection
    {
        return FinancialInsight::where('created_at', '>=', $since)
            ->orderByDesc('published_at')
            ->get();
    }

    public function chunkDigestRecipients(int $size, Closure $callback): void
    {
        User::where('insights_digest_enabled', true)
            ->select('id', 'name', 'email')
            ->chunk($size, $callback);
    }
}
