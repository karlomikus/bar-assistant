<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;
use Meilisearch\Client;
use Illuminate\Support\Str;
use Kami\Cocktail\Models\Glass;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Models\CocktailIngredient;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class KnowledgeSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_search_engine_indexes_chinese_facets_and_respects_the_bar_token(): void
    {
        if (config('scout.driver') !== 'meilisearch') {
            $this->markTestSkipped('Meilisearch is required for the tenant-token integration test.');
        }
        $host = config('scout.meilisearch.host');
        $client = new Client($host, config('scout.meilisearch.key'));
        // The test must never reuse an application index, even on a shared CI service.
        $uid = 'expand_' . Str::uuid();
        $ids = [Cocktail::class => $uid . '_cocktails', Ingredient::class => $uid . '_ingredients'];
        config(['scout.driver' => null]);
        $member = $this->setupBarMembership();
        $glass = Glass::factory()->for($member->bar)->create(['name' => 'Margarita']);
        $tequila = Ingredient::factory()->for($member->bar)->create(['name' => 'Tequila Blanco', 'catalog_id' => 'tequila-blanco']);
        $cocktail = Cocktail::factory()->for($member->bar)->create([
            'name' => 'Margarita', 'catalog_id' => 'margarita', 'glass_id' => $glass->id,
            'instructions' => 'Shake with ice and strain into a chilled cocktail glass.',
        ]);
        CocktailIngredient::factory()->for($tequila)->for($cocktail)->create(['amount' => 60, 'amount_max' => null, 'units' => 'ml', 'optional' => false]);
        resolve(KnowledgeSync::class)->bar($member->bar_id);
        config(['scout.driver' => 'meilisearch']);
        $key = $client->createKey([
            'actions' => ['search'], 'indexes' => array_values($ids),
            'expiresAt' => now()->addMinutes(5)->toAtomString(),
            'name' => $uid,
        ]);

        try {
            $member->bar->updateSearchToken($key->getUid(), $key->getKey());
            $tenant = new Client($host, $member->bar->search_token);
            $models = [$cocktail->refresh(), $tequila->refresh()];
            foreach ($models as $model) {
                $id = $ids[$model::class];
                $index = $client->index($id);
                $task = $index->updateSettings(config('scout.meilisearch.index-settings')[$model::class]);
                $this->assertSame('succeeded', $client->waitForTask($task['taskUid'], 15000)['status']);
                $doc = $model->toSearchableArray();
                $other = array_replace($doc, ['id' => $model->id + 1000, 'bar_id' => $model->bar_id + 1000]);
                $task = $index->addDocuments([$doc, $other], 'id');
                $this->assertSame('succeeded', $client->waitForTask($task['taskUid'], 15000)['status']);
                $this->assertCount(2, $index->search('')->getHits());
                $scoped = $tenant->index($id);
                $this->assertCount(0, $scoped->search('', ['filter' => 'bar_id = ' . $other['bar_id']])->getHits());
                foreach ($model instanceof Cocktail ? ['玛格丽特', 'Margarita', '摇和', '龙舌兰', '酸味', '摇酒壶', '进阶'] : ['龙舌兰', 'Tequila'] as $query) {
                    $this->assertSame([$model->id], array_column($scoped->search($query)->getHits(), 'id'), $query);
                }
            }
            $hits = $tenant->index($ids[Cocktail::class])->search('', [
                'filter' => 'difficulty = 2 AND techniques = shake AND flavors = "酸味" AND tools = Shaker',
                'sort' => ['difficulty:asc'],
            ])->getHits();
            $this->assertSame([$cocktail->id], array_column($hits, 'id'));
        } finally {
            $client->deleteKey($key->getUid());
            foreach ($ids as $id) {
                $client->deleteIndex($id);
            }
        }
    }
}
