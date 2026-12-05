<?php

declare(strict_types=1);

namespace App\Services\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;

/** Standard named Laravel reset route; no request-derived origin or callback. */
final class PasswordRecoveryMailContext
{
    public function validate(): string
    {
        $origin = config('app.url');
        $parts = is_string($origin) ? parse_url($origin) : false;
        $testing = app()->environment('testing');
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || !in_array($parts['scheme'], $testing ? ['http', 'https'] : ['https'], true)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
            || !in_array($parts['path'] ?? '', ['', '/'], true)
            || preg_match('/[\x00-\x20\x7f\\\\]/', $origin)
            || !$this->validHost($parts['host'])
            || (!$testing && in_array(strtolower($parts['host']), ['localhost', '127.0.0.1', '[::1]'], true))
            || (!$testing && config('app.debug'))
            || !Route::has('password.reset')
            || ResetPassword::$createUrlCallback !== null || ResetPassword::$toMailCallback !== null) {
            throw new RuntimeException('Recovery mail configuration unavailable.');
        }

        // Do not allow log, fallback-to-log, null or other unqualified transports.
        // Array transport is strictly a synthetic test facility.
        $name = config('mail.default');
        $driver = is_string($name) ? config('mail.mailers.'.$name.'.transport') : null;
        if ($driver !== 'smtp' && !($testing && $driver === 'array')) {
            throw new RuntimeException('Recovery mail configuration unavailable.');
        }
        // Check the actual cached transport too, not only configuration.
        $transport = Mail::mailer($name)->getSymfonyTransport();
        if (!($driver === 'smtp' && $transport instanceof EsmtpTransport)
            && !($testing && $driver === 'array' && $transport instanceof ArrayTransport)) {
            throw new RuntimeException('Recovery mail configuration unavailable.');
        }

        if ($transport instanceof EsmtpTransport) {
            $stream = $transport->getStream();
            if (!$stream instanceof SocketStream
                || (!$stream->isTLS() && !$transport->isTlsRequired())
                || ($stream->getStreamOptions()['ssl']['verify_peer'] ?? true) !== true
                || ($stream->getStreamOptions()['ssl']['verify_peer_name'] ?? true) !== true
                || ($stream->getStreamOptions()['ssl']['allow_self_signed'] ?? false) !== false
                || !is_finite($stream->getTimeout()) || $stream->getTimeout() <= 0
                || $stream->getTimeout() > 10) {
                throw new RuntimeException('Recovery mail configuration unavailable.');
            }
        }

        return rtrim($origin, '/');
    }

    private function validHost(string $host): bool
    {
        return filter_var(trim($host, '[]'), FILTER_VALIDATE_IP) !== false
            || filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    public function deliver(\Closure $send): void
    {
        $origin = $this->validate();
        $container = app();
        $original = $container->make('url');
        // Clone the generator so a previous HTTP Host/Forwarded header cannot
        // choose the recipient's destination. Restore even after mail failure.
        $isolated = clone $original;
        $isolated->useOrigin($origin);
        $isolated->forceScheme((string) parse_url($origin, PHP_URL_SCHEME));
        try {
            $container->instance('url', $isolated);
            $send();
        } finally {
            $container->instance('url', $original);
        }
    }
}
