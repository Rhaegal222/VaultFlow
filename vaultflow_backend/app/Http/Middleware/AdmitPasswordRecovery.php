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
            // A trust-all proxy configuration makes the origin bucket
            // attacker-controlled. Do not silently fall back to such a topology.
            foreach (Request::getTrustedProxies() as $proxy) {
                if (in_array($proxy, ['*', '**', '0.0.0.0/0', '::/0'], true)) {
                    throw new \RuntimeException('Recovery origin unavailable.');
                }
            }
            $allowed = $this->admission->admit($action, $request->input('email'), $request->ip());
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
