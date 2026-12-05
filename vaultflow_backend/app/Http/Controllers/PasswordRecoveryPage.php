<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PasswordRecoveryPage
{
    public function __invoke(Request $request): Response
    {
        $query = $request->query();
        $token = $query['token'] ?? null;
        $email = $query['email'] ?? null;
        // No account/proof lookup, no session, no consumption on GET.
        if (!is_string($token) || strlen($token) > 512 || $token === ''
            || !is_string($email) || strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->safeResponse('<!doctype html><html lang="en"><title>Password recovery</title><p>Invalid recovery link.</p></html>', 400);
        }

        $token = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $email = htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $html = <<<HTML
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Password recovery</title></head>
<body><main><h1>Reset password</h1>
<p>Choose a new password. The recovery service will return the result after submission.</p>
<form method="post" action="/api/v1/auth/reset-password">
<input type="hidden" name="token" value="{$token}">
<input type="hidden" name="email" value="{$email}">
<label>New password <input type="password" name="password" autocomplete="new-password" required></label>
<label>Confirm password <input type="password" name="password_confirmation" autocomplete="new-password" required></label>
<button type="submit">Reset password</button>
</form></main></body></html>
HTML;

        return $this->safeResponse($html, 200);
    }

    private function safeResponse(string $html, int $status): Response
    {
        return response($html, $status, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'Referrer-Policy' => 'no-referrer',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Content-Security-Policy' => "default-src 'none'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'",
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
