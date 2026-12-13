<?php

declare(strict_types=1);

namespace Kami\Cocktail\Services\Image;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Handler\CurlHandler;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\IpUtils;
use Kami\Cocktail\Exceptions\ImageFetchException;

/**
 * Fetches untrusted image URLs while restricting access to internal networks.
 *
 * Hostnames are resolved before the connection and the validated addresses are
 * pinned in cURL to prevent DNS rebinding. Redirects are followed manually
 * and every hop is re-validated against the same rules. The configured proxy
 * is intentionally not used because it may resolve destinations independently.
 */
final class SafeImageHttpClient
{
    private const int MAX_REDIRECTS = 5;

    private const int MAX_RESPONSE_BYTES = 50 * 1024 * 1024;

    private const int TIMEOUT_SECONDS = 10;

    /**
     * Fetch a URL and return its raw contents.
     *
     * Automatic decompression is disabled so compressed responses cannot bypass
     * the download limit.
     *
     * @throws ImageFetchException if the destination or response is unsafe
     */
    public function get(string $url): string
    {
        if (!extension_loaded('curl')) {
            throw new ImageFetchException('The cURL extension is required to fetch images.');
        }

        $response = null;

        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $port, $addresses] = $this->resolveDestination($url);
            $resolvedAddresses = array_map(
                static fn (string $address): string => str_contains($address, ':') ? '[' . $address . ']' : $address,
                $addresses,
            );
            $resolveHost = str_contains($host, ':') ? '[' . $host . ']' : $host;

            // Pin all validated addresses for direct connections so cURL cannot resolve the host again,
            // while still allowing IPv4/IPv6 fallback across the validated records.
            $response = Http::setHandler(new CurlHandler())
                ->withOptions([
                    'allow_redirects' => false,
                    'decode_content' => false,
                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => [$resolveHost . ':' . $port . ':' . implode(',', $resolvedAddresses)]],
                    'progress' => static function (int $total, int $downloaded): void {
                        if ($downloaded > self::MAX_RESPONSE_BYTES) {
                            throw new ImageFetchException('Image response exceeds the maximum size.');
                        }
                    },
                ])
                ->withHeaders(['Accept-Encoding' => 'identity'])
                ->timeout(self::TIMEOUT_SECONDS)
                ->get($url);

            $location = $response->header('Location');
            if (!$response->redirect() || $location === null || $location === '') {
                break;
            }

            if ($hop === self::MAX_REDIRECTS) {
                throw new ImageFetchException('Image URL redirects to many times.');
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($location));
        }

        if ($response === null) {
            throw new ImageFetchException('Unable to fetch image from URL.');
        }

        if (!$response->successful()) {
            throw new ImageFetchException('Image URL request failed with status code ' . $response->status() . '.');
        }

        return $response->body();
    }

    /**
     * Resolve a hostname and reject the entire result if any address is non-public.
     *
     * Hosts can be explicitly allowed with the `IMAGE_FETCH_ALLOWED_HOSTS` option
     * so self-hosted instances can fetch images from private networks.
     *
     * @return array{string, int, non-empty-list<string>} Hostname, port, and validated IP addresses to pin
     * @throws ImageFetchException if the URL or any resolved address is unsafe
     */
    private function resolveDestination(string $url): array
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new ImageFetchException('Invalid image URL.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new ImageFetchException('Only HTTP and HTTPS image URLs are allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $addresses = [$host];
        } else {
            // Numeric hostnames can be interpreted as IP addresses by cURL.
            if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)*[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/i', $host)) {
                throw new ImageFetchException('Invalid image URL hostname.');
            }

            $addresses = $this->resolveHostAddresses($host);
        }

        if ($addresses === []) {
            throw new ImageFetchException('Unable to resolve image URL hostname.');
        }

        $validatedAddresses = [];
        foreach ($addresses as $address) {
            $isPublic = filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) && !IpUtils::isPrivateIp($address);
            if ($isPublic || $this->isAllowlistedAddress($address)) {
                $validatedAddresses[] = $address;
                continue;
            }

            throw new ImageFetchException('Fetching images from non-public network addresses is not allowed.');
        }

        if ($validatedAddresses === []) {
            throw new ImageFetchException('Unable to resolve image URL hostname.');
        }

        return [$host, $port, array_values(array_unique($validatedAddresses))];
    }

    /**
     * @return string[]
     */
    private function resolveHostAddresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if ($records === false) {
            return [];
        }

        $addresses = [];
        foreach ($records as $record) {
            $address = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($address)) {
                $addresses[] = $address;
            }
        }

        return $addresses;
    }

    /**
     * Check whether a single address is explicitly allowlisted as an IP/CIDR entry.
     */
    private function isAllowlistedAddress(string $address): bool
    {
        $allowedHosts = config('bar-assistant.image_fetch.allowed_hosts');
        if (!is_array($allowedHosts)) {
            return false;
        }

        foreach ($allowedHosts as $allowedHost) {
            $allowedHost = strtolower(trim((string) $allowedHost));
            if ($allowedHost === '') {
                continue;
            }

            if (IpUtils::checkIp($address, $allowedHost)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check the hostname or one of the resolved addresses against the allowlist.
     *
     * @param string[] $addresses
     */
    private function isAllowedHost(string $host, array $addresses): bool
    {
        $allowedHosts = config('bar-assistant.image_fetch.allowed_hosts');
        if (!is_array($allowedHosts)) {
            return false;
        }

        foreach ($allowedHosts as $allowedHost) {
            $allowedHost = strtolower(trim((string) $allowedHost));
            if ($allowedHost === '') {
                continue;
            }

            if ($allowedHost === $host) {
                return true;
            }

            foreach ($addresses as $address) {
                if (IpUtils::checkIp($address, $allowedHost)) {
                    return true;
                }
            }
        }

        return false;
    }
}
