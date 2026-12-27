<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use Illuminate\Support\Facades\Http;

/** Avoid external requests and host DNS while retaining URL validation and response parsing. */
final class ScraperFixture
{
    /** @param array<string,mixed> $responses */
    public static function fake(string $host, array $responses): void
    {
        Http::preventStrayRequests();
        Http::fake($responses);
        config(['tests.scraper_host' => $host]);
    }
}

namespace Kami\Cocktail\Scraper;

/**
 * Test-only DNS record for the hostname explicitly mocked in this Laravel instance.
 * All other lookups use the normal resolver, including the network-safety tests.
 *
 * @return array<int, array<string,mixed>>|false
 */
function dns_get_record(string $host, int $type): array|false
{
    return $host === config('tests.scraper_host') ? [['ip' => '93.184.216.34']] : \dns_get_record($host, $type);
}
