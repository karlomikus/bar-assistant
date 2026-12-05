<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ImageSsrfTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_upload_by_url_to_internal_address_is_refused(): void
    {
        $this->actingAs(User::factory()->create());
        Http::fake();
        Http::preventStrayRequests();

        $environment = $this->app->environment();
        $this->assertTrue(stream_wrapper_unregister('http'));

        try {
            $this->assertTrue(stream_wrapper_register('http', FakeInternalHttpStream::class));
            FakeInternalHttpStream::$requests = [];

            $response = $this->postJson('/api/images', [
                'images' => [
                    ['image' => 'http://127.0.0.1:8099/secret-internal.png'],
                    ['image' => 'http://:8099/secret-internal.png'],
                ],
            ]);

            $response->assertUnprocessable();
            $this->assertSame([], FakeInternalHttpStream::$requests);
            Http::assertNothingSent();
            $this->assertDatabaseCount('images', 0);
        } finally {
            $this->app->instance('env', $environment);
            stream_wrapper_restore('http');
        }
    }

    public function test_cocktail_import_with_internal_image_url_does_not_fetch(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);
        Http::fake();
        Http::preventStrayRequests();

        $environment = $this->app->environment();
        $this->assertTrue(stream_wrapper_unregister('http'));

        try {
            $this->assertTrue(stream_wrapper_register('http', FakeInternalHttpStream::class));
            FakeInternalHttpStream::$requests = [];

            $source = json_encode([
                'name' => 'SSRF Import',
                'instructions' => 'Cocktail instructions go here',
                'description' => 'Cocktail description',
                'source' => 'https://barassistant.app',
                'glass' => 'Highball',
                'method' => 'Shake',
                'tags' => [],
                'images' => [
                    ['uri' => 'http://127.0.0.1:8099/secret-internal.png', 'placeholder_hash' => null, 'copyright' => null],
                ],
                'ingredients' => [
                    ['name' => 'Gin', 'amount' => 45, 'units' => 'ml', 'optional' => false, 'amount_max' => 60, 'note' => '', 'substitutes' => []],
                ],
            ]);

            $response = $this->postJson('/api/import/cocktail', [
                'source' => $source,
                'duplicate_actions' => 'none',
            ]);

            $response->assertCreated();
            $this->assertSame([], FakeInternalHttpStream::$requests);
            Http::assertNothingSent();
            $this->assertDatabaseCount('images', 0);
            $this->assertDatabaseHas('cocktails', [
                'bar_id' => $membership->bar_id,
                'name' => 'SSRF Import',
            ]);
        } finally {
            $this->app->instance('env', $environment);
            stream_wrapper_restore('http');
        }
    }
}
