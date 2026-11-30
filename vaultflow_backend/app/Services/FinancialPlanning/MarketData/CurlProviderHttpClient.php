<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/**
 * Read-only HTTPS client. IPv4-only initially; use an explicitly deployment-pinned globally routable address.
 * No redirects, proxies, cookies, automatic retry or raw diagnostics. No runtime DNS lookup.
 */
final class CurlProviderHttpClient implements ProviderHttpClient
{
    /** @param array<string,string> $pinnedAddresses Trusted deployment configuration, never request data. */
    public function __construct(private readonly array $pinnedAddresses = [], private readonly ?ProviderCredentialSource $credentials = null) {}

    public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds, int $maxResponseBytes, ?string $authentication = null): ProviderHttpResponse|MarketDataFailure
    {
        if (! function_exists('curl_init') || ! str_starts_with($url, 'https://'.$endpoint->host.$endpoint->path)
            || ! in_array(substr($url, strlen('https://'.$endpoint->host.$endpoint->path), 1), ['', '?'], true)
            || $timeoutMilliseconds < 1 || $timeoutMilliseconds > 30000 || $maxResponseBytes < 1 || $maxResponseBytes > 4194304) {
            return new MarketDataFailure('invalid_response');
        }
        $address = $this->pinnedAddresses[$endpoint->host] ?? null;
        if (! is_string($address) || ! self::isPublicIpv4($address)) {
            return new MarketDataFailure('temporarily_unavailable');
        }
        $parts = parse_url($url);
        if (! is_array($parts) || ($parts['scheme'] ?? null) !== 'https'
            || ($parts['host'] ?? null) !== $endpoint->host || ($parts['path'] ?? null) !== $endpoint->path
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['fragment'])
            || preg_match('/[\x00-\x20\x7f]/', $url)) {
            return new MarketDataFailure('invalid_response');
        }
        $headers = ['Accept: application/json', 'Accept-Encoding: identity'];
        if ($authentication !== null) {
            if ($authentication !== 'coingecko_demo' || $endpoint->host !== 'api.coingecko.com'
                || $endpoint->path !== '/api/v3/simple/price') {
                return new MarketDataFailure('authentication');
            }
            try {
                $secret = $this->credentials?->coinGeckoDemo();
            } catch (\Throwable) {
                return new MarketDataFailure('authentication');
            }
            if (! is_string($secret) || ! preg_match('/^[A-Za-z0-9_-]{1,256}$/D', $secret)) {
                return new MarketDataFailure('authentication');
            }
            $headers[] = 'x-cg-demo-api-key: '.$secret;
            unset($secret);
        }
        $curl = curl_init($url);
        if ($curl === false) {
            return new MarketDataFailure('temporarily_unavailable');
        }
        $body = '';
        $overflow = false;
        $retryAfter = null;
        $headerBytes = 0;
        try {
            $options = [
                CURLOPT_HTTPGET => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 0, CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE => [$endpoint->host.':443:'.$address],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4, CURLOPT_VERBOSE => false,
                CURLOPT_FRESH_CONNECT => true, CURLOPT_FORBID_REUSE => true,
                CURLOPT_CONNECTTIMEOUT_MS => $timeoutMilliseconds, CURLOPT_TIMEOUT_MS => $timeoutMilliseconds,
                CURLOPT_NOSIGNAL => true, CURLOPT_HTTPHEADER => $headers,
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$overflow, $maxResponseBytes): int {
                    if (strlen($body) + strlen($chunk) > $maxResponseBytes) {
                        $overflow = true;

                        return 0;
                    }
                    $body .= $chunk;

                    return strlen($chunk);
                },
                CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$retryAfter, &$headerBytes, &$overflow): int {
                    $headerBytes += strlen($line);
                    if ($headerBytes > 32768) {
                        $overflow = true;
                        return 0;
                    }
                    if (str_starts_with(strtoupper($line), 'HTTP/')) {
                        $retryAfter = null;
                    } elseif (preg_match('/^Retry-After:\\s*([0-9]{1,5})\\s*$/iD', trim($line), $match)) {
                        $seconds = (int) $match[1];
                        $retryAfter = $seconds <= 86400 ? $seconds : null;
                    }

                    return strlen($line);
                },
            ];
            $options[defined('CURLOPT_PROTOCOLS_STR') ? CURLOPT_PROTOCOLS_STR : CURLOPT_PROTOCOLS] = defined('CURLOPT_PROTOCOLS_STR') ? 'HTTPS' : CURLPROTO_HTTPS;
            if (! curl_setopt_array($curl, $options)) {
                return new MarketDataFailure('temporarily_unavailable');
            }
            if (curl_exec($curl) === false) {
                return new MarketDataFailure($overflow ? 'invalid_response' : (curl_errno($curl) === CURLE_OPERATION_TIMEDOUT ? 'timeout' : 'temporarily_unavailable'));
            }
            // Defense in depth: never accept a response from a different peer.
            if (curl_getinfo($curl, CURLINFO_PRIMARY_IP) !== $address
                || (int) curl_getinfo($curl, CURLINFO_PRIMARY_PORT) !== 443) {
                return new MarketDataFailure('invalid_response');
            }
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

            return new ProviderHttpResponse($status, $body, $retryAfter);
        } catch (\Throwable) {
            return new MarketDataFailure('temporarily_unavailable');
        } finally {
            // PHP 8.4 CurlHandle lifetime is reference-counted; no deprecated close call.
            unset($curl);
        }
    }

    public static function isPublicIpv4(string $address): bool
    {
        if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE) === false) {
            return false;
        }
        [$first, $second] = array_map('intval', explode('.', $address));

        return $first < 224 && ! ($first === 100 && $second >= 64 && $second <= 127);
    }
}
