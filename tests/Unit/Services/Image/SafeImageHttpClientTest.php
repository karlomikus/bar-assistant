<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Image;

use Throwable;
use Tests\TestCase;
use Kami\Cocktail\Exceptions\ImageFetchException;
use Kami\Cocktail\Services\Image\SafeImageHttpClient;

class SafeImageHttpClientTest extends TestCase
{
    public function test_rejects_internal_and_malformed_destinations(): void
    {
        $cases = [
            'empty host' => 'http://:8099/secret-internal.png',
            'loopback' => 'http://127.0.0.1:8099/secret-internal.png',
            'private 10/8' => 'http://10.0.0.5:8080/secret.png',
            'private 172.16' => 'http://172.16.0.9/secret.png',
            'private 192.168' => 'http://192.168.1.50/secret.png',
            'link-local metadata' => 'http://169.254.169.254/latest/meta-data/',
            'ipv6 loopback' => 'http://[::1]:8080/secret.png',
            'ipv6 unique local' => 'http://[fd00::1]:8080/secret.png',
            'decimal ip hostname' => 'http://2130706433/secret.png',
            'hex ip hostname' => 'http://0x7f000001/secret.png',
            'non-http scheme' => 'ftp://example.com/secret.png',
            'url credentials' => 'http://user:pass@example.com/secret.png',
        ];

        foreach ($cases as $label => $url) {
            try {
                (new SafeImageHttpClient())->get($url);
                $this->fail('A request to "' . $url . '" must not be attempted (' . $label . ').');
            } catch (ImageFetchException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_rejects_unresolvable_hostname(): void
    {
        $this->expectException(ImageFetchException::class);

        (new SafeImageHttpClient())->get('http://does-not-exist.invalid/secret.png');
    }

    public function test_allowlisted_host_bypasses_private_range_check(): void
    {
        config(['bar-assistant.image_fetch.allowed_hosts' => ['127.0.0.1']]);

        try {
            (new SafeImageHttpClient())->get('http://127.0.0.1:1/x.png');
            $this->fail('A closed local port must not resolve to a successful fetch.');
        } catch (ImageFetchException $e) {
            $this->fail('Allowlisted hosts must not be rejected by the private range check: ' . $e->getMessage());
        } catch (Throwable) {
            // The guard passed and the connection attempt failed as expected (nothing listens on port 1).
            $this->addToAssertionCount(1);
        }
    }
}
