<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Knowledge\Catalog;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Storage;
use Kami\Cocktail\External\BarOptionsEnum;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Knowledge\KnowledgeEdits;
use Kami\Cocktail\External\Import\FromDataPack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kami\Cocktail\External\Import\DataPackMediaMode;
use Kami\Cocktail\Services\CocktailCalculationService;

final class KnowledgeCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_actual_starter_pack_and_every_recipe_line_survive_sync(): void
    {
        $root = sys_get_temp_dir() . '/bar-expand-' . uniqid();
        config([
            'filesystems.disks.catalog.root' => $root . '/catalog',
            'filesystems.disks.uploads.root' => $root . '/uploads',
            'scout.driver' => null,
        ]);
        $member = $this->setupBarMembership();
        $this->actingAs($member->user);
        $disk = Storage::disk('data-files');
        $this->artisan('starter-media:publish')->assertSuccessful();
        resolve(FromDataPack::class)->process($disk, $member->bar_id, $member->user_id, BarOptionsEnum::Cocktails, DataPackMediaMode::StarterCatalog);
        $catalog = resolve(Catalog::class);
        $data = $catalog->read('cocktails');
        $this->assertCount(count($disk->directories('cocktails')), $data);
        $this->assertCount(count($disk->directories('ingredients')), $catalog->read('ingredients'));
        $terms = $catalog->read('techniques');
        $gear = $catalog->read('gear');
        $this->assertDatabaseCount('glasses', count($gear['glasses']));
        $this->assertDatabaseCount('utensils', count($gear['utensils']));
        $this->assertDatabaseHas('glasses', ['bar_id' => $member->bar_id, 'name' => 'Collins', 'volume' => $gear['glasses']['Collins']['capacity']]);
        $this->assertDatabaseHas('utensils', ['bar_id' => $member->bar_id, 'name' => 'French shaker']);
        $this->assertDatabaseCount('ingredients', count($disk->directories('ingredients')));
        $this->assertDatabaseCount('cocktails', count($disk->directories('cocktails')));
        $this->assertDatabaseCount('bar_ingredients', 0);
        $this->assertDatabaseCount('user_ingredients', 0);

        $ingredients = Ingredient::all()->keyBy('catalog_id');
        foreach ($disk->directories('ingredients') as $path) {
            $source = $disk->json($path . '/data.json');
            $ingredient = $ingredients[$source['_id']];
            $this->assertSame($source['name'], $ingredient->name);
            $this->assertSame((float) $source['strength'], $ingredient->strength, $path);
            $this->assertSame($catalog->read('ingredients')[$source['_id']], $ingredient->zh, $path);
            foreach (['name', 'description', 'category', 'uses', 'storage'] as $field) {
                $this->assertNotEmpty($ingredient->zh[$field], "$path $field");
            }
        }

        $lines = 0;
        $report = [];
        $differences = [];
        $calculator = resolve(CocktailCalculationService::class);
        $ids = $ingredients->pluck('catalog_id', 'id')->all();
        Cocktail::with(['ingredients.ingredient', 'ingredients.substitutes', 'method', 'glass'])->chunkById(100, function ($cocktails) use ($disk, $data, $ids, $terms, $gear, $calculator, &$differences, &$lines, &$report): void {
            foreach ($cocktails as $cocktail) {
                $id = $cocktail->catalog_id;
                $source = $disk->json("cocktails/$id/data.json");
                $this->assertSame($source['name'], $cocktail->name, $id);
                $this->assertSame($source['instructions'], $cocktail->instructions, $id);
                $this->assertSame($source['source'], $cocktail->source, $id);
                $this->assertSame($source['method'], $cocktail->method?->name, $id);
                $this->assertSame($source['glass'], $cocktail->glass?->name, $id);
                $this->assertEquals($calculator->calculateVolume($cocktail), $cocktail->volume_ml, $id);
                if ($cocktail->method !== null) {
                    $this->assertEquals($calculator->calculateAbv($cocktail), $cocktail->abv, $id);
                    $this->assertEquals($calculator->calculateCalories($cocktail), $cocktail->calories, $id);
                    if (abs($source['abv'] - $cocktail->abv) > 0.01) {
                        $differences[$id] = [(float) $source['abv'], (float) $cocktail->abv];
                    }
                } else {
                    $this->assertEquals($source['abv'], $cocktail->abv, $id);
                }
                $this->assertSame($data[$id], $cocktail->zh, $id);
                foreach (['name', 'description', 'instructions', 'tip', 'flavor'] as $field) {
                    $this->assertNotEmpty($cocktail->zh[$field], "$id $field");
                }
                $this->assertCount(count($source['ingredients']), $cocktail->ingredients, $id);
                foreach ($cocktail->ingredients as $i => $line) {
                    $input = $source['ingredients'][$i];
                    $this->assertSame($input['_id'], $ids[$line->ingredient_id], $id);
                    $this->assertSame((float) $input['amount'], (float) $line->amount, $id);
                    $this->assertEquals($input['amount_max'], $line->amount_max, $id);
                    $this->assertSame($input['units'], $line->units, $id);
                    $this->assertSame($input['optional'], (bool) $line->optional, $id);
                    $this->assertSame($input['note'], $line->note, $id);
                    $this->assertSame(array_column($input['substitutes'], '_id'), array_map(fn ($sub) => $ids[$sub->ingredient_id], $line->substitutes->all()), $id);
                    $lines++;
                }
                $p = $cocktail->preparation;
                $this->assertContains($cocktail->difficulty, [1, 2, 3]);
                $this->assertSame($cocktail->difficulty, $p['difficulty_profile']['level']);
                $this->assertNotEmpty($p['difficulty_profile']['reasons']);
                $this->assertNotEmpty($p['techniques'], $id);
                $this->assertSame([], array_diff($p['techniques'], array_keys($terms)), $id);
                $this->assertSame([], array_diff($p['tools'], array_keys($gear['utensils'])), $id);
                $this->assertNotNull(KnowledgeEdits::stepRows($cocktail, $p['steps']), $id);
                $sparkling = $cocktail->ingredients->filter(
                    static fn ($line) =>
                    $line->ingredient->zh['vessel'] === 'soda' || in_array('气泡', $line->ingredient->zh['flavor'], true)
                    || preg_match('~\b(?:sparkling|carbonated|fizzy)\b|气泡|起泡|含气~iu', $line->note ?? '')
                )->pluck('ingredient_id')->all();
                $this->assertPreparationOrder($id, $p['steps'], count($source['ingredients']), $sparkling);
                $this->assertSame('finish', $p['steps'][array_key_last($p['steps'])]['action'], $id);
                $this->assertSame(range(1, count($p['steps'])), array_column($p['steps'], 'step'), $id);
                $report[$id] = [$cocktail->difficulty, $p['simulation'], $p['difficulty_profile']['score'], $p['techniques'], $p['steps'], $p['simulation_notes'], $p['bases'], $p['tools']];
            }
        });
        $this->assertSame($lines, DB::table('cocktail_ingredients')->count());
        $this->assertEquals([
            'black-apple-old-fashioned' => [30.58, 30.85],
            'pistachio-martini' => [22.65, 25.87],
        ], $differences);
        $this->assertSame(['ingredients' => 0, 'cocktails' => 0], resolve(KnowledgeSync::class)->bar($member->bar_id, linkCatalog: true));
        if (getenv('KNOWLEDGE_REPORT')) {
            file_put_contents(getenv('KNOWLEDGE_REPORT'), json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }
        foreach ([
            'manhattan' => ['mixing:cube:108'],
            'margarita' => ['shaker:cube:108'],
            'whiskey-sour' => ['shaker:cube:432', 'glass:cube:108'],
            'singapore-sling' => ['shaker:cube:405'],
            'coffee-negroni' => ['mixing:cube:351', 'glass:cube:108'],
            'the-turnbuckle' => ['shaker:crushed:100'],
            'mai-tai' => ['shaker:cube:27'],
            'negroni' => ['glass:cube:108'],
            'gin-tonic' => ['glass:cube:189'],
            'mojito' => ['glass:cube:135'],
            'cuba-libre' => ['glass:cube:81'],
            'old-fashioned' => ['glass:cube:135'],
            'whisky-highball' => ['glass:cube:135'],
            'paloma' => ['glass:cube:81'],
            'coffee-julep' => ['glass:crushed:160', 'glass:crushed:45'],
            'parisien-mojito' => ['glass:crushed:95', 'glass:crushed:45'],
            'barmuda-triangle' => ['shaker:crushed:90'],
            'bahama-mama' => ['shaker:cube:135', 'glass:crushed:195'],
            'yacht-rock' => ['shaker:cube:81', 'glass:crushed:45'],
            'elusive-dreams' => ['shaker:block:65'],
            'golden-beautiful' => ['shaker:cube:108', 'glass:sphere:78'],
            'jungle-cruise' => ['shaker:crushed:54'],
            'jungle-bird' => ['shaker:cube:27', 'glass:crushed:350'],
            'electric-current-fizz' => ['shaker:cube:8', 'shaker:cube:108'],
            'snake-bit-sprout' => ['shaker:cube:108', 'glass:block:260', 'glass:crushed:45'],
            'lost-lake' => ['shaker:crushed:144', 'glass:crushed:144'],
            'blue-hawaii' => ['blender:crushed:72', 'glass:crushed:144'],
            'pina-colada' => ['blender:cube:162'],
            'daiquiri-4' => ['blender:crushed:45'],
            'monks-respite' => ['blender:crushed:180'],
            'frozen-margarita' => ['blender:crushed:234'],
            'jasmine' => ['shaker:cube:324'],
            'nice-by-way-of-antibes' => ['shaker:cube:216', 'glass:cube:27'],
            'second-line-season' => ['glass:crushed:130', 'shaker:cube:108'],
            'getaway-car' => ['shaker:crushed:225', 'glass:crushed:90'],
            'ti-punch-highball' => ['glass:cube:108'],
            'shaken-hands' => ['shaker:cube:27'],
            'apapacho-cafe' => ['shaker:cube:27'],
        ] as $id => $expected) {
            $ice = collect($report[$id][4])->where('action', 'ice')->map(
                static fn (array $step): string => implode(':', [$step['target'], $step['ice_kind'], $step['ice_ml']])
            )->values()->all();
            $this->assertSame($expected, $ice, $id);
        }
        $this->assertSame(['chill', 'measure', 'transfer', 'measure', 'transfer', 'stir', 'ice', 'top', 'garnish', 'finish'], array_column($report['sour-strawberry-highball'][4], 'action'));
        $espresso = collect($report['espresso-martini'][4])->firstWhere('units', 'strong');
        $this->assertSame(1.0, (float) $espresso['amount']);
        $this->assertStringContainsString('1 份浓缩咖啡（体积未标）', $espresso['description_zh']);
        $this->assertStringContainsString('1 strong', $espresso['caution']);
        $cream = collect($report['la-dominicana'][4])->firstWhere('units', 'hand-whipped');
        $this->assertStringContainsString('1 份手打淡奶油（体积未标）', $cream['description_zh']);
        $this->assertStringContainsString('1 hand-whipped', $cream['caution']);
        $egg = collect($report['wiz-fizz'][4])->firstWhere('units', '1');
        $this->assertStringContainsString('原表数量 1，单位待核', $egg['description_zh']);
        $this->assertStringContainsString('无法可靠换算', $egg['caution']);
        $this->assertStringContainsString('未注明冰量', collect($report['pina-colada'][4])->firstWhere('action', 'ice')['description_zh']);
        $this->assertSame(15, collect($report['pearl-diver'][4])->firstWhere('action', 'blend')['duration']);
        $this->assertSame('gardenia-mix', $ids[$report['pearl-diver'][4][0]['ingredient_id']]);
        $this->assertNotContains('express', $report['pearl-diver'][3]);
        $this->assertNotContains('garnish', $report['bellini'][3]);
        $this->assertNotContains('ice', $report['champagne-cocktail'][3]);
        $this->assertNotContains('blend', $report['ume-paloma'][3]);
        foreach (['airmail' => ['shake', 10], 'star' => ['stir', 10], 'white-mezcal-negroni' => ['stir', 5], 'daiquiri-4' => ['blend', 15]] as $id => [$action, $duration]) {
            $this->assertSame($duration, collect($report[$id][4])->firstWhere('action', $action)['duration'], $id);
        }
        foreach (['bobby-burns', 'bywater', 'apple-amaretto-sour'] as $withOtherGarnish) {
            $this->assertContains('garnish', $report[$withOtherGarnish][3], $withOtherGarnish);
        }
        foreach (['ce-soir', 'countermand', 'french-martini', 'grand-armys-amaretto-sour', 'hell-or-high-water', 'obituary', 'on-the-avenue', 'pousse-cafe', 'step-into-liquid', 'valkyrie', 'white-mezcal-negroni', 'yellow'] as $oilOnly) {
            $this->assertSame(['express', 'finish'], array_slice(array_column($report[$oilOnly][4], 'action'), -2), $oilOnly);
        }
        $this->assertSame(['chill', 'pour'], array_slice(array_column($report['remember-the-maine'][4], 'action'), 0, 2));
        $this->assertSame('absinthe', $ids[$report['remember-the-maine'][4][1]['ingredient_id']]);
        $this->assertSame(['shake', 'top', 'transfer', 'garnish', 'finish'], array_slice(array_column($report['jungle-cruise'][4], 'action'), -5));
        $this->assertSame('chill', $report['countermand'][4][0]['action']);
        $this->assertSame('marmalade', $ids[$report['breakfast-martini'][4][1]['ingredient_id']]);
        $this->assertSame(1, collect($report['breakfast-martini'][4])->where('action', 'stir')->count());
        foreach (['honey-nut-old-fashioned', 'the-nutty-oaxacan', 'sangria'] as $id) {
            $actions = array_column($report[$id][4], 'action');
            $this->assertTrue(array_search('stir', $actions, true) < array_search('ice', $actions, true), $id);
        }
        $this->assertSame(['dryShake', 'ice', 'garnish', 'transfer', 'top', 'finish'], array_slice(array_column($report['tequila-spritz'][4], 'action'), -6));
        $this->assertSame(['strain', 'pour', 'garnish', 'finish'], array_slice(array_column($report['alabama-slammer'][4], 'action'), -4));
        $this->assertSame(['stir', 'pour', 'garnish', 'finish'], array_slice(array_column($report['barrel-finished-la-louisiane'][4], 'action'), -4));
        $this->assertSame('coconut-water', $ids[collect($report['scotch-and-coconut'][4])->where('target', 'glass')->firstWhere('action', 'ice')['ingredient_id']]);
        foreach (['winter-lady', 'baby-turtle', 'amari-palmer', 'aspen-crud', 'missionarys-downfall'] as $id) {
            $this->assertSame('assisted', $report[$id][1], $id);
        }
        $this->assertSame(['shake', 'top', 'ice', 'strain', 'garnish', 'finish'], array_slice(array_column($report['lone-ranger'][4], 'action'), -6));
        $sparkling = collect($report['lone-ranger'][4])->firstWhere('action', 'top');
        $this->assertSame('rose-wine', $ids[$sparkling['ingredient_id']]);
        $this->assertSame('shaker', $sparkling['target']);
        $this->assertStringContainsString('不再摇和', $sparkling['caution']);
        $this->assertSame(['strain', 'ice', 'garnish', 'finish'], array_slice(array_column($report['ward-eight'][4], 'action'), -4));
        $this->assertSame('assisted', $report['ward-eight'][1]);
        $this->assertStringContainsString('咖啡滤纸', collect($report['clarified-new-york-sour'][4])->firstWhere('action', 'strain')['description_zh']);
        $this->assertSame(['orange', 'apple', 'sugar', 'red-wine'], array_slice(array_map(static fn ($id) => $ids[$id], array_filter(array_column($report['sangria'][4], 'ingredient_id'))), 0, 4));
        $this->assertSame(['stir', 'ice', 'garnish', 'finish'], array_slice(array_column($report['sangria'][4], 'action'), -4));
        $this->assertNotContains('shake', $report['old-salt'][3]);
        $this->assertSame('glass', collect($report['old-salt'][4])->firstWhere('source', 'shaker')['target']);
        $this->assertSame(['ice', 'top', 'garnish', 'finish'], array_slice(array_column($report['cantaritos'][4], 'action'), -4));
        $this->assertSame('garnish', $report['el-gibson'][4][1]['action']);
        $this->assertContains('express', $report['step-into-liquid'][3]);
        $this->assertStringContainsString('吧勺背', collect($report['toby-cecchinis-gin-tonic'][4])->firstWhere('action', 'strain')['description_zh']);
        $this->assertSame([null, null, 60], collect($report['wiz-fizz'][4])->where('action', 'dryShake')->pluck('duration')->all());
        $this->assertSame(10, collect($report['trasatlantico-fizz'][4])->firstWhere('action', 'dryShake')['duration']);
        $this->assertSame(2, collect($report['rocket-power'][4])->where('action', 'shake')->count());
        $this->assertSame(3, collect($report['st-regis-julep'][4])->where('action', 'ice')->count());
        foreach (['basil-julep', 'kiwi-swizzle', 'parisien-mojito', 'coffee-julep'] as $id) {
            $this->assertSame(2, collect($report[$id][4])->where('action', 'ice')->count(), $id);
        }
        $this->assertNotContains('ice', $report['charles-dickens-punch'][3]);
        $this->assertSame('sugar', $ids[$report['irish-coffee-2'][4][0]['ingredient_id']]);
        $this->assertSame(2, collect($report['irish-coffee-2'][4])->where('action', 'stir')->count());
        $this->assertSame(['top', 'ice', 'strain', 'stir', 'garnish', 'finish'], array_slice(array_column($report['sitting-pretty'][4], 'action'), -6));
        $this->assertSame(['express', 'doubleStrain', 'garnish', 'finish'], array_slice(array_column($report['the-mahatma'][4], 'action'), -4));
        $this->assertSame('mixing', collect($report['belleville'][4])->firstWhere('action', 'express')['target']);
        foreach (['zombie-spritz' => 'rose-wine', 'snake-bit-sprout' => 'apple-cider', 'beuser-angus-special' => 'orange-flower-water', 'jimmy-dean' => 'tea'] as $id => $expected) {
            $this->assertSame($expected, $ids[collect($report[$id][4])->firstWhere('action', 'top')['ingredient_id']], $id);
        }
        $this->assertSame('mixing', collect($report['porn-star-martini'][4])->firstWhere('action', 'pour')['target']);
        foreach (['pearl-diver', 'second-line-season', 'bloody-caesar', 'white-russian-gus-sip-and-dip', 'split-decision', 'gin-it'] as $id) {
            $this->assertNotEmpty(collect($report[$id][4])->where('action', 'ice')->where('target', 'glass'), $id);
        }
        foreach (['pisco-sour', 'new-york-sour', 'illegal', 'whiskey-sour', 'banana-daiquiri', 'bee-sting'] as $id) {
            $this->assertSame('assisted', $report[$id][1]);
            $this->assertStringContainsString('核对来源', implode('', array_column($report[$id][4], 'caution')), $id);
        }
        $this->assertStringContainsString('吧勺背', collect($report['gin-tonic'][4])->firstWhere('action', 'top')['description_zh']);
        foreach ($terms as $technique => $definition) {
            foreach ($definition['examples'] as $example) {
                $this->assertContains($technique, $report[$example][3], $example);
            }
        }
        $this->assertSame(1, $report['gin-tonic'][0]);
        $this->assertSame(1, $report['screwdriver'][0]);
        $this->assertSame(1, $report['negroni'][0]);
        $this->assertSame(2, $report['margarita'][0]);
        $this->assertSame(3, $report['ramos-fizz'][0]);
        $this->assertSame(3, $report['b-52'][0]);
        $this->assertContains('reverseDryShake', $report['ramos-fizz'][3]);
        $this->assertContains('shake', $report['daiquiri'][3]);
        $this->assertContains('prep', $report['daiquiri'][3]);
        $this->assertContains('prep', $report['whiskey-apple-highball'][3]);
        $this->assertContains('foam', $report['espresso-martini'][3]);
        $this->assertContains('foam', $report['cafe-calva'][3]);
        $this->assertSame(2, $report['daiquiri'][0]);
        $this->assertSame(2, $report['espresso-martini'][0]);
        $this->assertContains('doubleStrain', $report['ramos-fizz'][3]);
        $this->assertSame(120, collect($report['ramos-fizz'][4])->firstWhere('action', 'shake')['duration']);
        $this->assertSame(60, collect($report['ramos-fizz'][4])->firstWhere('action', 'dryShake')['duration']);
        $this->assertSame(2, collect($report['b-52'][4])->where('action', 'layer')->count());
        foreach (['manhattan', 'martini', 'sidecar', 'espresso-martini', 'singapore-sling', 'ramos-fizz'] as $id) {
            $this->assertEmpty(collect($report[$id][4])->where('action', 'ice')->where('target', 'glass'), $id);
        }
        $this->assertSame(['chill', 'ice', 'measure', 'transfer', 'garnish', 'top', 'stir', 'finish'], array_column($report['gin-tonic'][4], 'action'));
        $this->assertTrue(collect($report['whiskey-sour'][4])->where('action', 'ice')->firstWhere('target', 'glass')['optional']);
        $this->assertNotContains('ice', $report['moscow-mule'][3]);
        $this->assertSame(['measure', 'transfer', 'top', 'measure', 'transfer', 'stir', 'garnish', 'finish'], array_column($report['moscow-mule'][4], 'action'));
        foreach (['manhattan', 'martini', 'margarita', 'whiskey-sour', 'cosmopolitan', 'mai-tai', 'singapore-sling', 'ramos-fizz', 'boulevardier'] as $id) {
            $actions = array_column($report[$id][4], 'action');
            $this->assertTrue(array_search('ice', $actions, true) < array_search('measure', $actions, true), $id);
        }
        foreach (['mojito', 'paloma', 'bloody-mary', 'boulevardier', 'americano', 'mulled-wine', 'whiskey-smash', 'whisky-highball'] as $id) {
            $this->assertSame('assisted', $report[$id][1], $id);
            $this->assertNotEmpty($report[$id][5], $id);
        }
        $this->assertSame('glass', $report['mulled-wine'][4][0]['target']);
        $this->assertNotContains('mixing', array_column($report['mulled-wine'][4], 'target'));
        $this->assertSame(['stir', 'measure', 'transfer', 'garnish', 'finish'], array_slice(array_column($report['mulled-wine'][4], 'action'), -5));
        $this->assertTrue(collect($report['amaretto-sour'][4])->firstWhere('action', 'dryShake')['optional']);
        $this->assertSame(10, collect($report['amaretto-sour'][4])->firstWhere('action', 'shake')['duration']);
        $this->assertContains('doubleStrain', $report['blackberry-whiskey-smash'][3]);
        $this->assertNotContains('shake', $report['bobby-heugels-tequila-sunrise'][3]);
        $this->assertNotContains('stir', array_column($report['tequila-sunrise'][4], 'action'));
        $this->assertNotContains('stir', $report['tequila-sunrise'][3]);
        $this->assertContains('reverseDryShake', $report['pistachio-martini'][3]);
        $this->assertSame(3, collect($report['wiz-fizz'][4])->where('action', 'dryShake')->count());
        $this->assertNotContains('muddle', $report['jungle-cruise'][3]);
        $this->assertNotContains('muddle', $report['tunnel-vision'][3]);
        foreach (['angie', 'bees-knees', 'pinch-hitter'] as $id) {
            $this->assertContains('shake', $report[$id][3], $id);
            $this->assertContains('strain', $report[$id][3], $id);
        }
        $this->assertContains('dryShake', $report['caribbean-parachute'][3]);
        $this->assertContains('rim', $report['see-you-on-wednesday'][3]);
        $this->assertSame('assisted', $report['see-you-on-wednesday'][1]);
        $this->assertSame(1, collect($report['see-you-on-wednesday'][4])->where('action', 'ice')->where('target', 'glass')->count());
        foreach (['non-alc-hurricane', 'tea-time', 'tonic-rickey', 'bloody-caesar', 'clover-leaf', 'reno'] as $id) {
            $this->assertNotContains('无酒精', Cocktail::where('catalog_id', $id)->sole()->preparation['flavors']);
        }
        $this->assertNotContains('layer', $report['calvados-tonic'][3]);
        $this->assertSame(3, $report['clarified-new-york-sour'][0]);
        $this->assertSame(1, collect($report['the-doctors-orders'][4])->where('action', 'layer')->count());

        $headers = ['Bar-Assistant-Bar-Id' => $member->bar_id];
        foreach (['玛格丽特', 'Margarita', '金酒', 'Gin', '摇和', '酸味', '摇酒壶', '高球杯', '高级'] as $name) {
            $response = $this->getJson('/api/cocktails?filter[name]=' . rawurlencode($name), $headers)->assertOk();
            $this->assertGreaterThan(0, $response->json('meta.total'), $name);
            $this->assertLessThan(count($report), $response->json('meta.total'), $name);
        }
        foreach (['Gin and Tonic' => 'gin-tonic', 'Whisky Sour' => 'whiskey-sour', 'Boston Sour' => 'whiskey-sour', 'Ramos Gin Fizz' => 'ramos-fizz', 'Pina Colada' => 'pina-colada'] as $query => $key) {
            $this->getJson('/api/cocktails?per_page=1&sort=relevance&filter[name]=' . rawurlencode($query), $headers)
                ->assertOk()->assertJsonPath('data.0.catalog_id', $key);
        }
        foreach (["Widow's Kiss" => 'widows-kiss', 'Whiskey Peach Smash' => 'whiskey-peach-smash', 'Corpse Reviver No. 2' => 'corpse-reviver-2', 'Amaretto Sour' => 'amaretto-sour-jeffrey-morgenthaler'] as $query => $key) {
            $this->getJson('/api/cocktails?filter[catalog_id]=' . $key . '&filter[name]=' . rawurlencode($query), $headers)
                ->assertOk()->assertJsonPath('data.0.catalog_id', $key);
        }
        $this->getJson('/api/ingredients?filter[catalog_id]=pimms-1&filter[name]=Pimm%27s%20%231', $headers)
            ->assertOk()->assertJsonPath('data.0.catalog_id', 'pimms-1');
        $this->getJson('/api/ingredients?per_page=1&sort=relevance&filter[name]=Creme%20de%20cassis', $headers)
            ->assertOk()->assertJsonPath('data.0.catalog_id', 'creme-de-cassis');
        $this->getJson('/api/cocktails?filter[catalog_id]=gin-tonic,margarita&sort=difficulty', $headers)->assertOk()
            ->assertJsonCount(2, 'data')->assertJsonPath('data.0.catalog_id', 'gin-tonic')->assertJsonPath('data.1.zh.name', '玛格丽特');
        $this->getJson('/api/cocktails?filter[difficulty]=2&filter[base]=tequila&filter[technique]=shake&filter[flavor]=酸味&filter[tool]=Shaker&filter[catalog_id]=margarita', $headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.catalog_id', 'margarita');
        $this->getJson('/api/ingredients?filter[name]=金酒&filter[catalog_id]=gin', $headers)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.zh.name', '金酒');
        $this->getJson('/api/ingredients?per_page=500&page=1&include=prices,tasteDescriptors,substitutes', $headers)
            ->assertOk()->assertJsonCount(count($ids), 'data')
            ->assertJsonStructure(['data' => [['prices', 'taste_descriptors', 'can_be_substituted_with', 'used_as_substitute_for']]]);
        // Original v6.17.1 bars have neither ingredient nor cocktail links.
        DB::table('ingredients')->where('bar_id', $member->bar_id)->update(['catalog_id' => null]);
        DB::table('cocktails')->where('bar_id', $member->bar_id)->update(['catalog_id' => null]);
        $sync = resolve(KnowledgeSync::class);
        $sync->bar($member->bar_id, linkCatalog: true);
        $this->assertSame(count($ids), Ingredient::whereNotNull('catalog_id')->count());
        $this->assertSame(count($report), Cocktail::whereNotNull('catalog_id')->count());
        $this->assertSame(['ingredients' => 0, 'cocktails' => 0], $sync->bar($member->bar_id, linkCatalog: true));
    }

    /**
     * @param list<array<string,mixed>> $steps
     * @param list<int> $sparkling
     */
    private function assertPreparationOrder(string $id, array $steps, int $lines, array $sparkling): void
    {
        $contents = array_fill_keys(\Kami\Cocktail\Knowledge\PreparationStep::CONTAINERS, 0);
        $gas = array_fill_keys(array_keys($contents), false);
        foreach ($steps as $step) {
            $target = $step['target'];
            $source = $step['source'];
            if ($step['action'] === 'ice' && $step['ingredient_id'] === null) {
                $this->assertContains($step['ice_kind'], \Kami\Cocktail\Knowledge\PreparationStep::ICE_KINDS, $id);
                $this->assertGreaterThanOrEqual(0.1, $step['ice_ml'], $id);
                $this->assertLessThanOrEqual(1200, $step['ice_ml'], $id);
                $this->assertNull($step['amount'], $id);
                $this->assertNull($step['units'], $id);
            } else {
                $this->assertArrayNotHasKey('ice_kind', $step, $id);
                $this->assertArrayNotHasKey('ice_ml', $step, $id);
            }
            if ($step['ingredient_id'] !== null) {
                $contents[$target]++;
                $gas[$target] = $gas[$target] || in_array($step['ingredient_id'], $sparkling, true);
            } elseif ($source !== null) {
                $this->assertGreaterThan(0, $contents[$source], $id . ' transfers from empty ' . $source);
                $contents[$target] += $contents[$source];
                $contents[$source] = 0;
                $gas[$target] = $gas[$target] || $gas[$source];
                $gas[$source] = false;
            } elseif (in_array($step['action'], ['stir', 'shake', 'dryShake', 'muddle', 'blend', 'finish'], true)) {
                $this->assertGreaterThan(0, $contents[$target], $id . ' uses empty ' . $target);
                if (in_array($step['action'], ['shake', 'dryShake', 'blend'], true)) {
                    $this->assertFalse($gas[$target], $id . ' seals a sparkling ingredient');
                }
            }
        }
        $sideDrink = $id === 'porn-star-martini' ? 1 : 0;
        $this->assertSame($sideDrink, $contents['mixing'], $id);
        $this->assertSame($lines - $sideDrink, $contents['glass'], $id);
    }
}
