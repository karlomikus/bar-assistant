<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\Glass;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Queue;
use Kami\Cocktail\Models\BarMembership;
use Kami\Cocktail\Models\CocktailMethod;
use Kami\Cocktail\Models\Enums\UserRoleEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class KnowledgeControllerTest extends TestCase
{
    use RefreshDatabase;

    private BarMembership $member;
    private Ingredient $gin;
    private Ingredient $other;
    private Cocktail $recipe;

    /** @var array<string,mixed> */
    private array $body;

    protected function setUp(): void
    {
        parent::setUp();
        config(['scout.driver' => null]);
        $this->member = $this->setupBarMembership();
        $this->actingAs($this->member->user);
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->member->bar_id);
        $bar = $this->member->bar;
        $this->gin = Ingredient::factory()->for($bar)->create(['name' => 'Gin', 'catalog_id' => 'gin', 'strength' => 40]);
        $this->other = Ingredient::factory()->for($bar)->create(['name' => 'Bitter Orange', 'strength' => 30]);
        $method = CocktailMethod::factory()->for($bar)->create(['name' => 'Stir']);
        $glass = Glass::factory()->for($bar)->create(['name' => 'Cocktail']);
        $this->artisan('knowledge:sync', ['--bar' => $bar->id, '--no-index' => true])->assertSuccessful();
        $this->body = [
            'name' => '本店试调',
            'instructions' => 'Stir with ice in a mixing glass, then strain into a cocktail glass.',
            'cocktail_method_id' => $method->id,
            'glass_id' => $glass->id,
            'ingredients' => [[
                'ingredient_id' => $this->gin->id,
                'amount' => 30, 'units' => 'ml', 'sort' => 1, 'optional' => false,
                'substitutes' => [['ingredient_id' => $this->other->id]],
            ]],
        ];
        $this->postJson('/api/cocktails', $this->body)->assertCreated();
        $this->recipe = Cocktail::sole();
    }

    public function test_post_can_atomically_save_an_original_or_variant_plan_and_rolls_back_on_mismatch(): void
    {
        $steps = $this->recipe->preparation['steps'];
        $steps[0]['description_zh'] = '这是我的精确用量';
        $input = array_replace($this->body, [
            'name' => '本店变体',
            'parent_cocktail_id' => $this->recipe->id,
            'preparation_steps' => $steps,
            'practice_water_ml' => 4.75,
        ]);

        $invalid = $input;
        $index = array_search('measure', array_column($steps, 'action'), true);
        $invalid['preparation_steps'][$index]['amount'] = 10;
        $invalid['tags'] = ['不应创建'];
        $this->postJson('/api/cocktails', $invalid)->assertUnprocessable()->assertJsonValidationErrors('steps');
        $this->assertDatabaseCount('cocktails', 1);
        $this->assertDatabaseCount('cocktail_ingredients', 1);
        $this->assertDatabaseMissing('tags', ['name' => '不应创建']);

        $this->postJson('/api/cocktails', $input)->assertCreated();
        $variant = Cocktail::where('parent_cocktail_id', $this->recipe->id)->sole();
        $this->assertTrue($variant->preparation['steps_manual']);
        $this->assertSame(4.75, $variant->knowledge_overrides['practice_water_ml']);
        $this->assertSame($steps[0]['description_zh'], $variant->preparation['steps'][0]['description_zh']);
        $this->assertFalse($this->recipe->refresh()->preparation['steps_manual']);
        $this->putJson('/api/cocktails/' . $variant->id, $input)->assertUnprocessable();
    }

    public function test_practice_ice_is_separate_from_ingredients_and_meltwater(): void
    {
        $this->withHeader('Accept-Language', 'zh-CN');
        $steps = $this->recipe->preparation['steps'];
        $ice = array_search('ice', array_column($steps, 'action'), true);
        $this->assertNotFalse($ice);
        $this->assertSame(108, $steps[$ice]['ice_ml']);
        $this->assertSame('cube', $steps[$ice]['ice_kind']);
        $steps[$ice]['ice_ml'] = 78.5;
        $steps[$ice]['ice_kind'] = 'sphere';
        $input = array_replace($this->body, ['name' => '单独设定冰型', 'preparation_steps' => $steps]);
        $this->postJson('/api/cocktails', $input)->assertCreated();
        $copy = Cocktail::where('name', $input['name'])->sole();
        $path = '/api/cocktails/' . $copy->id;
        $this->getJson($path)->assertOk()->assertJsonPath("data.steps.$ice.ice_kind", 'sphere')
            ->assertJsonPath("data.steps.$ice.ice_ml", 78.5)->assertJsonPath('data.practice_water_ml', null);
        $this->assertSame($this->recipe->abv, $copy->abv);
        $this->assertSame($this->recipe->volume_ml, $copy->volume_ml);
        $this->assertCount(1, $copy->ingredients);

        foreach ([['ice_ml', 0], ['ice_ml', 0.09], ['ice_ml', 1200.01], ['ice_ml', null], ['ice_kind', 'other'], ['ice_kind', null]] as [$field, $value]) {
            $bad = $steps;
            $bad[$ice][$field] = $value;
            $this->patchJson($path . '/knowledge', ['steps' => $bad])->assertUnprocessable()
                ->assertJsonValidationErrors("steps.$ice.$field");
        }
        $bad = $steps;
        $last = array_key_last($steps);
        $bad[$last]['ice_kind'] = 'cube';
        $this->patchJson($path . '/knowledge', ['steps' => $bad])->assertUnprocessable()
            ->assertJsonValidationErrors("steps.$last.ice_kind")
            ->assertJsonPath('message', '只有不引用配方原料的加冰步骤才能指定练习冰的占位体积或冰型。');
        $bad = $steps;
        $bad[$ice]['ingredient_id'] = $this->gin->id;
        $bad[$ice]['amount'] = 30;
        $bad[$ice]['units'] = 'ml';
        $this->patchJson($path . '/knowledge', ['steps' => $bad])->assertUnprocessable()
            ->assertJsonValidationErrors("steps.$ice.ice_ml");

        unset($steps[$ice]['ice_kind']);
        foreach ([0.1, 1200] as $ml) {
            $steps[$ice]['ice_ml'] = $ml;
            $this->patchJson($path . '/knowledge', ['steps' => $steps])->assertOk()
                ->assertJsonPath("data.steps.$ice.ice_ml", $ml)->assertJsonMissingPath("data.steps.$ice.ice_kind");
        }
        unset($steps[$ice]['ice_ml']);
        $steps[$ice]['ice_kind'] = 'block';
        $this->patchJson($path . '/knowledge', ['steps' => $steps])->assertOk()
            ->assertJsonPath("data.steps.$ice.ice_kind", 'block')->assertJsonMissingPath("data.steps.$ice.ice_ml");
        $this->artisan('knowledge:sync', ['--bar' => $copy->bar_id, '--no-index' => true])->assertSuccessful();
        $this->getJson($path)->assertOk()->assertJsonPath("data.steps.$ice.ice_kind", 'block')
            ->assertJsonMissingPath("data.steps.$ice.ice_ml");
    }

    public function test_practice_water_is_an_estimate_and_expires_only_when_formula_or_method_changes(): void
    {
        $input = array_replace($this->body, ['name' => '保留融水']);
        $this->postJson('/api/cocktails', $input + ['practice_water_ml' => 6.25])->assertCreated();
        $recipe = Cocktail::where('name', $input['name'])->sole();
        $path = '/api/cocktails/' . $recipe->id;
        $this->assertSame($this->recipe->abv, $recipe->abv);
        $this->assertSame($this->recipe->volume_ml, $recipe->volume_ml);
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', 6.25);
        $this->patchJson($path . '/knowledge', ['steps' => $recipe->preparation['steps']])->assertOk()
            ->assertJsonPath('data.practice_water_ml', 6.25);
        $this->putJson($path, $input + ['description' => '修改不影响演练的文字'])->assertNoContent();
        $this->artisan('knowledge:sync', ['--bar' => $recipe->bar_id, '--no-index' => true])->assertSuccessful();
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', 6.25);
        $input['ingredients'][0]['amount'] = 60;
        $this->putJson($path, $input)->assertNoContent();
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', null)
            ->assertJsonPath('data.steps_stale', true);
        $this->assertArrayNotHasKey('practice_water_ml', $recipe->refresh()->knowledge_overrides);

        $input['name'] = '更换方法';
        $this->postJson('/api/cocktails', $input + ['practice_water_ml' => 0])->assertCreated();
        $path = '/api/cocktails/' . Cocktail::where('name', $input['name'])->sole()->id;
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', 0);
        $input['cocktail_method_id'] = null;
        $this->putJson($path, $input)->assertNoContent();
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', null);
    }

    public function test_practice_water_accepts_only_bounded_estimates_on_create_and_tracks_method_edits(): void
    {
        foreach ([-0.01, 100000.01, 'unknown', []] as $invalid) {
            $this->postJson('/api/cocktails', $this->body + ['practice_water_ml' => $invalid])
                ->assertUnprocessable()->assertJsonValidationErrors('practice_water_ml');
        }
        $this->assertDatabaseCount('cocktails', 1);
        $this->putJson('/api/cocktails/' . $this->recipe->id, $this->body + ['practice_water_ml' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('practice_water_ml');
        foreach ([null, 100000] as $value) {
            $this->postJson('/api/cocktails', $this->body + ['practice_water_ml' => $value])->assertCreated();
            $path = '/api/cocktails/' . Cocktail::orderByDesc('id')->firstOrFail()->id;
            $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', $value);
        }
        $this->putJson('/api/cocktail-methods/' . $this->body['cocktail_method_id'], [
            'name' => 'Stir', 'dilution_percentage' => $this->recipe->method->dilution_percentage === 20 ? 15 : 20,
        ])->assertNoContent();
        $this->getJson($path)->assertOk()->assertJsonPath('data.practice_water_ml', null);
    }

    public function test_relevance_prioritizes_bilingual_names_over_ingredient_matches_before_pagination(): void
    {
        $this->body['name'] = 'Gin';
        $this->postJson('/api/cocktails', $this->body)->assertCreated();
        $gin = Cocktail::where('name', 'Gin')->sole();
        $this->patchJson('/api/cocktails/' . $gin->id . '/knowledge', ['zh' => ['name' => '金酒', 'aliases' => ['琴酒', 'Gimlet']]])->assertOk();
        $this->body['name'] = 'A Gin Gimlet';
        $this->postJson('/api/cocktails', $this->body)->assertCreated();
        foreach (['金酒', 'gIN', '琴酒', 'gimLET'] as $q) {
            $this->getJson('/api/cocktails?per_page=1&sort=relevance&filter[name]=' . $q)
                ->assertOk()->assertJsonPath('data.0.id', $gin->id);
        }
        $this->getJson('/api/cocktails?per_page=1&sort=name&filter[name]=gin')
            ->assertOk()->assertJsonPath('data.0.name', 'A Gin Gimlet');
        Ingredient::factory()->for($this->member->bar)->create(['name' => 'A London Gin']);
        $this->getJson('/api/ingredients?per_page=1&sort=relevance&filter[name]=gin')
            ->assertOk()->assertJsonPath('data.0.id', $this->gin->id);
        $this->getJson('/api/ingredients?per_page=1&sort=-relevance&filter[name]=gin')
            ->assertOk()->assertJsonPath('data.0.name', 'A London Gin');
    }

    public function test_chinese_urls_keep_distinct_ids_and_repair_numeric_slugs_on_sync(): void
    {
        $bar = $this->member->bar;
        $this->assertSame('本店试调-' . $bar->id, $this->recipe->slug);
        $this->body['name'] = '青柠实验 · 柠檬变体';
        $this->body['parent_cocktail_id'] = $this->recipe->id;
        $this->postJson('/api/cocktails', $this->body)->assertCreated();
        $variant = Cocktail::orderByDesc('id')->firstOrFail();
        $this->assertSame('青柠实验-柠檬变体-' . $bar->id, $variant->slug);
        $this->getJson('/api/cocktails/' . rawurlencode($variant->slug))->assertOk()->assertJsonPath('data.id', $variant->id);
        $this->postJson('/api/cocktails', $this->body)->assertCreated();
        $duplicate = Cocktail::orderByDesc('id')->firstOrFail();
        $this->assertSame($variant->slug . '-1', $duplicate->slug);

        $ingredient = Ingredient::factory()->for($bar)->create(['name' => '青柠汁', 'slug' => null]);
        $sameName = Ingredient::factory()->for($bar)->create(['name' => '青柠汁', 'slug' => null]);
        $this->assertSame('青柠汁-' . $bar->id, $ingredient->slug);
        $this->assertSame($ingredient->slug . '-1', $sameName->slug);
        $this->getJson('/api/ingredients/' . rawurlencode($ingredient->slug))->assertOk()->assertJsonPath('data.id', $ingredient->id);
        $this->getJson('/api/ingredients/' . $this->gin->slug . '/cocktails')->assertOk()
            ->assertJsonPath('data.0.short_ingredients_zh', ['金酒']);

        Cocktail::whereKey($variant->id)->update(['slug' => (string) $this->recipe->id]);
        Ingredient::whereKey($ingredient->id)->update(['slug' => (string) $this->gin->id]);
        Bar::whereKey($bar->id)->update(['slug' => '-1', 'name' => '本地酒吧']);
        $this->getJson('/api/cocktails/' . $this->recipe->id)->assertOk()->assertJsonPath('data.id', $this->recipe->id);
        $this->getJson('/api/cocktails/' . $variant->id)->assertOk()->assertJsonPath('data.id', $variant->id);
        $this->getJson('/api/ingredients/' . $this->gin->id)->assertOk()->assertJsonPath('data.id', $this->gin->id);

        $this->artisan('knowledge:sync', ['--bar' => $bar->id, '--no-index' => true])->assertSuccessful();
        $this->assertSame($variant->slug, $variant->fresh()->slug);
        $this->assertSame($ingredient->slug, $ingredient->fresh()->slug);
        $this->assertSame('本地酒吧', $bar->fresh()->slug);
        $this->assertSame($duplicate->slug, $duplicate->fresh()->slug);
        $this->putJson('/api/cocktails/' . $variant->id, $this->body)->assertNoContent();
        $this->assertSame($variant->slug, $variant->fresh()->slug);
    }

    public function test_ingredient_categories_combine_with_chinese_search_and_current_bar(): void
    {
        $this->postJson('/api/ingredients', ['name' => '柠檬金酒', 'parent_ingredient_id' => $this->gin->id])->assertCreated();
        $this->postJson('/api/ingredients', ['name' => '干金酒', 'parent_ingredient_id' => $this->gin->id])->assertCreated();
        $this->postJson('/api/ingredients', ['name' => '橙味酒', 'parent_ingredient_id' => $this->other->id])->assertCreated();
        $foreign = Ingredient::factory()->create();
        Ingredient::factory()->for($foreign->bar)->create(['materialized_path' => $foreign->id . '/', 'name' => '柠檬酒']);
        $ids = implode(',', [$foreign->id, $this->gin->id, $this->other->id]);
        $this->getJson('/api/ingredients?filter[descendants_of]=' . $ids . '&filter[name]=柠檬')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', '柠檬金酒');
        $this->getJson('/api/ingredients?filter[descendants_of]=' . $ids)->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_chinese_bars_get_unique_slugs_and_numeric_bar_ids_are_reserved(): void
    {
        Queue::fake();
        $this->postJson('/api/bars', ['name' => '小酒馆'])->assertCreated();
        $this->postJson('/api/bars', ['name' => '小酒馆'])->assertCreated();
        $this->assertSame(['小酒馆', '小酒馆-1'], Bar::where('name', '小酒馆')->orderBy('id')->pluck('slug')->all());
        $this->postJson('/api/bars', ['name' => '212'])->assertCreated();
        $this->assertSame('bar-212', Bar::where('name', '212')->value('slug'));
        $this->postJson('/api/bars', ['name' => '单号', 'slug' => '212'])->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->postJson('/api/bars', ['name' => '酒吧一', 'slug' => '经典 调酒'])->assertCreated();
        $this->assertSame('经典-调酒', Bar::where('name', '酒吧一')->value('slug'));
    }

    public function test_corrections_survive_repeated_sync_and_a_recipe_change_does_not_silently_change_manual_steps(): void
    {
        $url = '/api/cocktails/' . $this->recipe->id;
        $data = $this->getJson($url)->assertOk()->assertJsonPath('data.catalog_id', null)
            ->assertJsonPath('data.ingredients.0.ingredient.zh.name', '金酒')->json('data');
        $this->assertSame(['measure', 'transfer', 'ice', 'stir', 'strain', 'finish'], array_column($data['steps'], 'action'));

        $steps = $data['steps'];
        $steps[3]['description_zh'] = '贴壁匀速搅拌。';
        $steps[3]['duration'] = 15;
        $this->patchJson("$url/knowledge", [
            'difficulty' => 3,
            'zh' => ['name' => '试调一号', 'aliases' => ['苦橙试调'], 'flavor' => ['苦味']],
            'steps' => $steps,
        ])->assertOk()->assertJsonPath('data.difficulty', 3)->assertJsonPath('data.difficulty_profile.manual', true)
            ->assertJsonPath('data.difficulty_profile.score', $data['difficulty_profile']['score'])
            ->assertJsonPath('data.steps_manual', true)->assertJsonPath('data.steps.3.duration', 15);
        $this->artisan('knowledge:sync', ['--no-index' => true])->assertSuccessful();
        $this->getJson('/api/cocktails?filter[name]=苦橙试调&filter[difficulty]=3&filter[flavor]=苦味')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.zh.name', '试调一号')
            ->assertJsonPath('data.0.steps.3.description_zh', '贴壁匀速搅拌。');
        $this->getJson('/api/cocktails?filter[name]=%25')->assertOk()->assertJsonCount(0, 'data');
        $this->body['ingredients'][0]['amount'] = 45;
        $this->putJson($url, $this->body)->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('data.name', '本店试调')->assertJsonPath('data.zh.name', '试调一号')
            ->assertJsonPath('data.steps.0.amount', 45)->assertJsonPath('data.steps_manual', false)
            ->assertJsonPath('data.steps_stale', true)->assertJsonPath('data.simulation', 'assisted');
        $this->assertSame(30, $this->recipe->refresh()->knowledge_overrides['steps'][0]['amount']);
        $this->patchJson("$url/knowledge", ['steps' => null, 'zh' => null, 'difficulty' => null])
            ->assertOk()->assertJsonPath('data.zh', null)->assertJsonPath('data.steps_stale', false)
            ->assertJsonPath('data.difficulty_profile.manual', false);
        $this->assertNull($this->recipe->refresh()->knowledge_overrides);
        $this->assertDatabaseCount('bar_ingredients', 0);
        $this->assertDatabaseCount('user_ingredients', 0);
    }

    public function test_bidirectional_substitutions_and_ingredient_translation_refresh_in_all_affected_recipes(): void
    {
        $list = $this->getJson('/api/ingredients?include=prices,tasteDescriptors,substitutes')
            ->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame($this->gin->id, $list[0]['used_as_substitute_for'][0]['id']);
        $this->assertSame($this->other->id, $list[1]['can_be_substituted_with'][0]['id']);
        $url = '/api/ingredients/' . $this->gin->id . '/knowledge';
        $this->patchJson($url, ['zh' => ['name' => '本店杜松子酒']])->assertOk()->assertJsonPath('data.name', 'Gin')
            ->assertJsonPath('data.zh.name', '本店杜松子酒');
        $this->patchJson($url, ['zh' => ['aliases' => ['试验基酒']]])->assertOk()->assertJsonPath('data.zh.name', '本店杜松子酒');
        $response = $this->getJson('/api/cocktails?filter[name]=试验基酒')->assertOk()->assertJsonCount(1, 'data');
        $this->assertStringContainsString('本店杜松子酒', $response->json('data.0.steps.0.description_zh'));
        $this->patchJson($url, ['zh' => null])->assertOk()->assertJsonPath('data.zh.name', '金酒');
        $this->getJson('/api/cocktails?filter[name]=试验基酒')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_foreign_identifiers_unauthorized_tokens_and_invalid_steps_are_rejected(): void
    {
        $url = '/api/cocktails/' . $this->recipe->id . '/knowledge';
        $foreign = $this->setupBarMembership(UserRoleEnum::Guest);
        $otherCocktail = Cocktail::factory()->for($foreign->bar)->create();
        $otherIngredient = Ingredient::factory()->for($foreign->bar)->create(['catalog_id' => 'gin']);
        $this->patchJson('/api/cocktails/' . $otherCocktail->id . '/knowledge', ['difficulty' => 3])->assertNotFound();
        $this->patchJson('/api/ingredients/' . $otherIngredient->id . '/knowledge', ['zh' => ['name' => '未知']])->assertNotFound();
        $this->patchJson($url, ['difficulty' => 4])->assertUnprocessable();
        $this->patchJson($url, ['zh' => ['bar_id' => $foreign->bar_id]])->assertUnprocessable();
        $steps = $this->recipe->preparation['steps'];
        foreach (['ingredient_id' => $otherIngredient->id, 'units' => 'oz', 'amount' => 4, 'optional' => true, 'action' => 'impossible', 'target' => 'shaker'] as $field => $value) {
            $changed = $steps;
            $changed[0][$field] = $value;
            $this->patchJson($url, ['steps' => $changed])->assertUnprocessable();
        }
        $this->patchJson($url, ['steps' => array_slice($steps, 1)])->assertUnprocessable();
        $this->patchJson($url, ['steps' => array_slice($steps, 0, -1)])->assertUnprocessable();
        $this->actingAs($this->member->user, abilities: ['cocktails.read']);
        $this->patchJson($url, ['difficulty' => 3])->assertForbidden();
        $this->actingAs($foreign->user)->withHeader('Bar-Assistant-Bar-Id', (string) $foreign->bar_id);
        $this->patchJson('/api/cocktails/' . $otherCocktail->id . '/knowledge', ['difficulty' => 3])->assertForbidden();
        $this->assertNull($this->recipe->refresh()->knowledge_overrides);
    }

    public function test_repeated_ingredient_occurrences_are_distinct_on_save_edit_and_removal(): void
    {
        $url = '/api/cocktails/' . $this->recipe->id;
        $this->body['ingredients'][] = [
            'ingredient_id' => $this->gin->id, 'amount' => 5, 'units' => 'ml', 'sort' => 2, 'optional' => true,
        ];
        $this->putJson($url, $this->body)->assertNoContent();
        $recipe = $this->getJson($url)->assertOk()->assertJsonCount(2, 'data.ingredients')
            ->assertJsonPath('data.ingredients.0.amount', 30)->assertJsonPath('data.ingredients.1.amount', 5)->json('data');
        $this->patchJson("$url/knowledge", ['steps' => $recipe['steps']])->assertOk();
        array_pop($this->body['ingredients']);
        $this->putJson($url, $this->body)->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data.ingredients')->assertJsonPath('data.steps_stale', true);
    }
}
