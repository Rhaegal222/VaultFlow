<?php
declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Prevent caching of sensitive document and payroll responses. */
final class PrivateDocumentResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        return self::protect($response);
    }

    public static function protect(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        return $response;
    }
}
