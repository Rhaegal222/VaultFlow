<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

/**
 * Read-only HTTPS client. IPv4-only initially; pin a globally routable DNS result to prevent rebinding.
 * No redirects, proxies, cookies, credentials, automatic retry or raw diagnostics.
 */
final class CurlProviderHttpClient implements ProviderHttpClient
{
    public function get(ProviderHttpEndpoint $endpoint, string $url, int $timeoutMilliseconds, int $maxResponseBytes): ProviderHttpResponse|MarketDataFailure
    {
        if (! function_exists('curl_init') || ! str_starts_with($url, 'https://'.$endpoint->host.$endpoint->path)
            || ! in_array(substr($url, strlen('https://'.$endpoint->host.$endpoint->path), 1), ['', '?'], true)
            || $timeoutMilliseconds < 1 || $timeoutMilliseconds > 30000 || $maxResponseBytes < 1 || $maxResponseBytes > 4194304) {
            return new MarketDataFailure('invalid_response');
        }
        // DNS resolution is a separate system call; deployment must bound resolver time.
        $addresses = @gethostbynamel($endpoint->host);
        if (! is_array($addresses) || $addresses === [] || count($addresses) > 64) {
            return new MarketDataFailure('temporarily_unavailable');
        }
        foreach ($addresses as $address) {
            if (! self::isPublicIpv4($address)) {
                return new MarketDataFailure('invalid_response');
            }
        }
        $curl = curl_init($url);
        if ($curl === false) {
            return new MarketDataFailure('temporarily_unavailable');
        }
        $body = '';
        $overflow = false;
        $retryAfter = null;
        try {
            $options = [
                CURLOPT_HTTPGET => true, CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_MAXREDIRS => 0, CURLOPT_PROXY => '', CURLOPT_NOPROXY => '*',
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE => [$endpoint->host.':443:'.$addresses[0]],
                CURLOPT_CONNECTTIMEOUT_MS => $timeoutMilliseconds, CURLOPT_TIMEOUT_MS => $timeoutMilliseconds,
                CURLOPT_NOSIGNAL => true, CURLOPT_HTTPHEADER => ['Accept: application/json', 'Accept-Encoding: identity'],
                CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body, &$overflow, $maxResponseBytes): int {
                    if (strlen($body) + strlen($chunk) > $maxResponseBytes) {
                        $overflow = true;

                        return 0;
                    }
                    $body .= $chunk;

                    return strlen($chunk);
                },
                CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$retryAfter): int {
                    if (preg_match('/^HTTP\\//i', $line)) {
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
            $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

            return new ProviderHttpResponse($status, $body, $retryAfter);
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
