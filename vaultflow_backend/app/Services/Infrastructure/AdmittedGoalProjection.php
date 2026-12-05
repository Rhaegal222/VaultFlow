<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use App\Models\FinancialGoal;
use App\Responses\ErrorResponse;
use App\Responses\ResultResponse;
use App\Services\GoalProjectionService;
use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Internal candidate only. No public route, capacity defaults or fallback.
 * The caller supplies the authenticated owner and reviewed server-side capacity.
 */
final class AdmittedGoalProjection
{
    private const MESSAGE = 'Goal projection computed successfully';

    public function project(
        Connection $connection, int $ownerId, string $goalId,
        int $ownerSlots, int $globalSlots, array $query
    ): ?ResultResponse {
        return $this->run($connection, $ownerId, $goalId, $ownerSlots, $globalSlots, self::projectionWork($query));
    }

    private static function projectionWork(array $query): Closure
    {
        return static function (FinancialGoal $goal) use ($query): array {
            if (! is_callable([GoalProjectionService::class, 'parseHorizon'])
                || ! is_callable([GoalProjectionService::class, 'parseDirection'])) {
                throw new RuntimeException('Bounded projection engine unavailable.');
            }

            $months = GoalProjectionService::parseHorizon(array_key_exists('months', $query)
                ? $query['months'] : GoalProjectionService::DEFAULT_HORIZON_MONTHS);
            $direction = array_key_exists('target_direction', $query)
                ? GoalProjectionService::parseDirection($query['target_direction']) : null;

            return (new GoalProjectionService())->projectGoal($goal, $months, $direction);
        };
    }

    /** Worker entrypoint only; never use the generation-free test adapter for an HTTP route. */
    public function projectGenerationHttp(
        Connection $connection, int $ownerId, string $goalId, int $generation,
        int $ownerSlots, int $globalSlots, array $query
    ): JsonResponse {
        $response = $this->run($connection, $ownerId, $goalId, $ownerSlots, $globalSlots,
            self::projectionWork($query), $generation);
        if ($response === null) {
            $response = new ErrorResponse('Projection temporarily unavailable.', 503);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }


    /**
     * Candidate HTTP boundary, not a registered route. Capacity is a shared
     * service constraint, not a per-client rate limit. Do not retry internally,
     * invent a Retry-After interval or convert infrastructure failures to success.
     */
    public function projectHttp(
        Connection $connection, int $ownerId, string $goalId,
        int $ownerSlots, int $globalSlots, array $query
    ): JsonResponse {
        $response = $this->project($connection, $ownerId, $goalId, $ownerSlots, $globalSlots, $query);
        if ($response === null) {
            $response = new ErrorResponse('Projection temporarily unavailable.', 503);
        }
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /**
     * Trusted internal projection callback, not a sandbox or extension point
     * for request-controlled code. It must bound all computation and use only
     * the supplied model's pinned connection. null denotes capacity denial.
     */
    public function run(
        Connection $connection, int $ownerId, string $goalId,
        int $ownerSlots, int $globalSlots, Closure $project, ?int $generation = null
    ): ?ResultResponse {
        $response = null;

        $work = static function (Connection $db) use ($ownerId, $goalId, $project, &$response): string {
                $name = $db->getName();
                if (! is_string($name) || $name === '') {
                    throw new RuntimeException('Projection connection must be named.');
                }
                $model = (new FinancialGoal())->setConnection($name);
                if ($model->getConnection() !== $db
                    || $model->scenarios()->getRelated()->getConnection() !== $db) {
                    throw new RuntimeException('Projection model connection mismatch.');
                }

                if (! Str::isUuid($goalId)) {
                    throw (new ModelNotFoundException())->setModel(FinancialGoal::class, [$goalId]);
                }
                // Do not trust a route-bound model or a preloaded relation.
                $goal = $model->newQuery()->whereKey($goalId)->where('user_id', $ownerId)->first();
                if ($goal === null) {
                    // Preserve existing missing (404) versus foreign (403)
                    // semantics without loading another owner's payload.
                    if ($model->newQuery()->whereKey($goalId)->exists()) {
                        throw new AccessDeniedHttpException('This action is unauthorized.');
                    }
                    throw (new ModelNotFoundException())->setModel(FinancialGoal::class, [$goalId]);
                }
                if ($goal->getConnection() !== $db || $goal->relationLoaded('scenarios')
                    || $goal->scenarios()->getRelated()->getConnection() !== $db) {
                    throw new RuntimeException('Projection model connection mismatch.');
                }

                // Encode the existing response envelope under admission, not
                // after releasing capacity. Return that very response object
                // only after the pinned transaction commits successfully.
                $response = new ResultResponse($project($goal), self::MESSAGE);
                $content = $response->getContent();
                if (! is_string($content)) {
                    throw new RuntimeException('Projection response was not materialized.');
                }

                return $content;
            };

        $body = $generation === null
            ? (new ProjectionAdmission($connection->getPdo()))->tryRunLaravel($connection, $ownerId, $ownerSlots, $globalSlots, $work)
            : (new ProjectionCapacityGeneration())->runLaravel($connection, $ownerId, $generation, $ownerSlots, $globalSlots, $work);

        if ($body === null) {
            return null;
        }
        if (! $response instanceof ResultResponse || $response->getContent() !== $body) {
            throw new RuntimeException('Projection response changed after admission.');
        }

        return $response;
    }
}
