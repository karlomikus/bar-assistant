<?php

namespace Tests\Feature\Http;

use Tests\TestCase;
use Symfony\Component\Yaml\Yaml;

class ServerControllerTest extends TestCase
{
    public function test_version_response(): void
    {
        $response = $this->getJson('/api/server/version');

        $response->assertStatus(200);

        $this->assertNotNull($response['data']['type']);
        $this->assertNotNull($response['data']['version']);
        $this->assertNotNull($response['data']['search_host']);
        $this->assertNotNull($response['data']['search_version']);
    }

    public function test_openapi_response(): void
    {
        $response = $this->getJson('/api/server/openapi')->assertOk();
        $spec = Yaml::parse($response->getContent());
        $titles = trans('endpoints', [], 'zh_CN');
        $ids = [];

        foreach ($spec['paths'] as $route) {
            foreach ($route as $operation) {
                $id = $operation['operationId'];
                $this->assertArrayHasKey($id, $titles['operations']);
                $this->assertArrayHasKey($operation['tags'][0], $titles['tags']);
                $this->assertNotContains($id, $ids);
                foreach ($operation['parameters'] ?? [] as $parameter) {
                    if ($parameter['in'] === 'header') {
                        continue;
                    }
                    if (isset($parameter['schema']['properties'])) {
                        foreach (array_keys($parameter['schema']['properties']) as $field) {
                            $this->assertArrayHasKey($parameter['name'] . '[' . $field . ']', $titles['fields']);
                        }
                    } else {
                        $this->assertArrayHasKey($parameter['name'], $titles['fields']);
                    }
                }
                $ids[] = $id;
            }
        }
        $this->assertEqualsCanonicalizing(array_keys($titles['operations']), $ids);
    }

    public function test_offline_reference_contains_its_own_schema_and_language_switch(): void
    {
        $this->get('/', ['Accept-Language' => 'zh-CN'])->assertOk()->assertSee('本地 API 文档');
        $this->get('/', ['Accept-Language' => 'en'])->assertOk()->assertSee('local API reference');
        $this->get('/reference', ['Accept-Language' => 'zh-CN'])
            ->assertOk()
            ->assertSee('本地 API 文档')
            ->assertSee('showServerVersion')
            ->assertSee('api-reference/reference.js')
            ->assertDontSee('cdn.jsdelivr.net')
            ->assertDontSee('proxy.scalar.com');

        $this->get('/reference?lang=en')
            ->assertOk()
            ->assertSee('Local API reference')
            ->assertSee('Download OpenAPI');
    }
}
