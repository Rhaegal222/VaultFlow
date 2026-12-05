<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    /**
     * Handle an incoming request.
     *
     * Blocks requests from users who:
     * 1. Have 2FA enabled
     * 2. Are using a token with only 'issue:2fa' ability (not yet verified)
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return PrivateDocumentResponse::protect(response()->json([
                'success' => false,
                'message' => __('auth.token_invalid'),
            ], 401));
        }

        // Check if user has 2FA enabled and hasn't verified yet
        // A user with a 2FA-limited token will only have 'issue:2fa' ability
        if (!$user->tokenCan('*')) {
            return PrivateDocumentResponse::protect(response()->json([
                'success' => false,
                'message' => __('auth.2fa_required'),
                'data' => ['2fa_pending' => true],
            ], 403));
        }

        return $next($request);
    }
}
