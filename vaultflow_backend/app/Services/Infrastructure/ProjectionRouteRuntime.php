<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use App\Http\Middleware\PrivateDocumentResponse;
use App\Responses\ErrorResponse;
use App\Services\GoalProjectionService;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/** Explicitly bound only after operational qualification; no capacity or deadline defaults. */
final class ProjectionRouteRuntime
{
    public function __construct(
        private readonly string $phpCli,
        private readonly int $timeoutMs,
        private readonly int $outputLimit,
        private readonly array $workerEnvironment,
    ) {}

    private function isolatedEnvironment(): array
    {
        $allowed = [
            'APP_ENV', 'VAULTFLOW_PROJECTION_GENERATION', 'VAULTFLOW_PROJECTION_OWNER_SLOTS',
            'VAULTFLOW_PROJECTION_GLOBAL_SLOTS', 'VAULTFLOW_PROJECTION_DB_HOST',
            'VAULTFLOW_PROJECTION_DB_PORT', 'VAULTFLOW_PROJECTION_DB_DATABASE',
            'VAULTFLOW_PROJECTION_DB_USERNAME', 'VAULTFLOW_PROJECTION_DB_PASSWORD',
            'VAULTFLOW_PROJECTION_DB_SSLMODE',
        ];
        if (array_diff(array_keys($this->workerEnvironment), $allowed)
            || array_diff($allowed, array_keys($this->workerEnvironment))) {
            throw new RuntimeException('Invalid projection worker environment.');
        }
        foreach ($this->workerEnvironment as $value) {
            if (! is_string($value) || str_contains($value, "\0")) {
                throw new RuntimeException('Invalid projection worker environment.');
            }
        }
        if (! preg_match('/\A[A-Za-z0-9_-]{1,32}\z/D', $this->workerEnvironment['APP_ENV'])) {
            throw new RuntimeException('Invalid projection worker environment.');
        }

        // Do not inherit web credentials or permit a default database/queue connection.
        return $this->workerEnvironment + [
            'DB_CONNECTION'=>'projection_worker_disabled', 'CACHE_STORE'=>'array',
            'SESSION_DRIVER'=>'array', 'QUEUE_CONNECTION'=>'projection_worker_disabled',
            'MAIL_MAILER'=>'array', 'BROADCAST_CONNECTION'=>'null', 'LOG_CHANNEL'=>'stderr',
        ];
    }

    public function projectHttp(int $ownerId, string $goalId, array $query): HttpResponse
    {
        if ($ownerId < 1 || ! Str::isUuid($goalId)) {
            throw new RuntimeException('Invalid projection caller context.');
        }
        // Preserve the existing controller's input validation order after owner authorization.
        // Only the two canonical bounded fields cross the private worker pipe.
        $bounded = ['months' => GoalProjectionService::parseHorizon(array_key_exists('months', $query)
            ? $query['months'] : GoalProjectionService::DEFAULT_HORIZON_MONTHS)];
        if (array_key_exists('target_direction', $query)) {
            $bounded['target_direction'] = GoalProjectionService::parseDirection($query['target_direction']);
        }

        try {
            $input = json_encode(['owner_id'=>$ownerId, 'goal_id'=>$goalId, 'query'=>$bounded], JSON_THROW_ON_ERROR);
            $supervisor = new ProjectionWorkerSupervisor($this->phpCli, base_path('scripts/project-goal-worker.php'), $this->isolatedEnvironment());
            $output = $supervisor->run($input, $this->timeoutMs, $this->outputLimit);
            if (! preg_match('/\A(?:200|403|404|422|500|503)\n/', $output)) {
                throw new RuntimeException('Invalid projection worker result.');
            }
            $status = (int) substr($output, 0, 3);
            $body = substr($output, 4);
            $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
            if (! is_array($decoded) || ($decoded['success'] ?? null) !== ($status === 200)
                || ! is_string($decoded['message'] ?? null)
                || ($status === 200 && (array_keys($decoded) !== ['success','message','data'] || ! is_array($decoded['data'])))
                || ($status !== 200 && (array_keys($decoded) !== ['success','message','errors']
                    || ($decoded['errors'] !== null && ! is_array($decoded['errors']))))) {
                throw new RuntimeException('Invalid projection worker envelope.');
            }

            // Preserve the already encoded response body; never recompute in the HTTP process.
            return PrivateDocumentResponse::protect(new Response($body, $status, ['Content-Type'=>'application/json']));
        } catch (\Throwable) {
            return PrivateDocumentResponse::protect(new ErrorResponse('Internal server error', 500));
        }
    }
}
