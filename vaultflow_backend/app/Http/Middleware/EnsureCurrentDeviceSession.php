<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\Auth\CurrentDeviceSession;
use App\Models\User;
use App\Responses\AuthFailureResponse;
use App\Services\Auth\CurrentDeviceSessionVerifier;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureCurrentDeviceSession
{
    public function __construct(private CurrentDeviceSessionVerifier $verifier) {}

    public function handle(Request $request, Closure $next, string $role = 'access'): Response
    {
        $request->attributes->remove(CurrentDeviceSession::class);
        try {
            $user = $request->user();
            $context = $this->verifier->verify($user instanceof User ? $user : null, $request->bearerToken(), $role);
        } catch (AuthenticationException $error) {
            return PrivateDocumentResponse::protect(AuthFailureResponse::fromThrowable($error));
        }

        $request->attributes->set(CurrentDeviceSession::class, $context);

        return PrivateDocumentResponse::protect($next($request));
    }
}
