<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Responses\AuthFailureResponse;
use App\Responses\ErrorResponse;
use App\Services\Auth\PasswordRecoveryAdmission;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final readonly class AdmitPasswordRecovery
{
    public function __construct(private PasswordRecoveryAdmission $admission) {}

    public function handle(Request $request, Closure $next, string $action): Response
    {
        try {
            // Recovery is peer-only. Laravel may already have expanded
            // REMOTE_ADDR or a wildcard to an effective trusted address.
            // Reject ALL nonempty trusted proxy lists, including fixed CIDRs:
            // a reverse-proxy topology needs a separately reviewed contract.
            if (Request::getTrustedProxies() !== []) {
                throw new \RuntimeException('Recovery origin unavailable.');
            }
            // Never use ip()/ips(), Forwarded, X-Forwarded-For or a
            // dynamically trusted calling address as the quota identity.
            $peer = $request->server->get('REMOTE_ADDR');
            $allowed = $this->admission->admit($action, $request->input('email'),
                is_string($peer) ? $peer : null);
        } catch (Throwable) {
            // No local fallback, retry or broker invocation; no exception data.
            return PrivateDocumentResponse::protect(AuthFailureResponse::unavailable());
        }
        if (!$allowed) {
            $response = new ErrorResponse(__('auth.service_unavailable'), 429, ['code' => 'AUTH_RECOVERY_THROTTLED']);
            // Fixed conservative retry horizon independent of the exhausted bucket.
            $response->headers->set('Retry-After', $action === 'forgot' ? '60' : '300');
            return PrivateDocumentResponse::protect($response);
        }
        return $next($request);
    }
}
