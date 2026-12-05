<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use InvalidArgumentException;

/** Trusted deployment configuration only; never construct from a user URL or provider response. */
final readonly class ProviderHttpEndpoint
{
    public function __construct(public string $host, public string $path)
    {
        if (strlen($host) > 253 || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/D', $host)
            || strlen($path) > 256 || ! preg_match('~^/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+$~D', $path)) {
            throw new InvalidArgumentException('Invalid fixed provider endpoint.');
        }
    }

    /** @param array<string,string> $parameters Nonsecret public market identifiers only. */
    public function url(array $parameters): string
    {
        if (count($parameters) > 32) {
            throw new InvalidArgumentException('Too many market request parameters.');
        }
        foreach ($parameters as $key => $value) {
            if (! is_string($key) || ! preg_match('/^[a-zA-Z][a-zA-Z0-9_]{0,63}$/D', $key)
                || ! is_string($value) || ! preg_match('~^[A-Za-z0-9._:/,+-]{1,256}$~D', $value)) {
                throw new InvalidArgumentException('Invalid market request parameter.');
            }
        }
        ksort($parameters, SORT_STRING);

        return 'https://'.$this->host.$this->path.($parameters === [] ? '' : '?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986));
    }
}
