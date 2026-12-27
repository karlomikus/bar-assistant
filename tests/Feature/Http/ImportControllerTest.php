<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Support\Facades\Http;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\CocktailMethod;
use Tests\Infrastructure\ScraperFixture;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_scrapes_from_url(): void
    {
        ScraperFixture::fake('barassistant.app', [
            'https://barassistant.app/robots.txt' => Http::response("User-agent: *\nAllow: /"),
            'https://barassistant.app/recipe' => Http::response('<!DOCTYPE html><script type="application/ld+json">' . file_get_contents(base_path('tests/fixtures/external/json-ld.json')) . '</script>'),
        ]);
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);
        $response = $this->postJson('/api/import/scrape', [
            'source' => 'https://barassistant.app/recipe'
        ]);

        $this->assertSame(200, $response->status(), $response->getContent());
        $response->assertJsonPath('data.schema.name', 'Gin and Tonic')
            ->assertJsonPath('data.schema.instructions', '1. Cocktail instructions go here');
        Http::assertSentCount(2);
    }

    public function test_import_uses_local_bottle_strengths_and_flags_unnamed_strengths_in_schema_v4(): void
    {
        $member = $this->setupBarMembership();
        $this->actingAs($member->user);
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $member->bar_id);
        Ingredient::factory()->for($member->bar)->create(['name' => '基酒', 'strength' => 40]);
        Ingredient::factory()->for($member->bar)->create(['name' => '辅料', 'strength' => 0]);
        CocktailMethod::factory()->for($member->bar)->create(['name' => 'Build', 'dilution_percentage' => 0]);

        $recipe = ['name' => '回归测试', 'instructions' => '直调', 'method' => 'Build', 'ingredients' => [
            ['name' => '基酒', 'amount' => 45, 'units' => 'ml'],
            ['name' => '辅料', 'amount' => 15, 'units' => 'ml'],
        ]];
        $this->postJson('/api/import/cocktail', ['source' => json_encode($recipe)])->assertCreated();
        $this->assertEquals(30, Cocktail::sole()->abv);

        $recipe['ingredients'][0]['name'] = '新原料';
        $this->postJson('/api/import/cocktail', ['source' => $recipe, 'duplicate_actions' => 'overwrite'])->assertCreated();
        $ingredient = Ingredient::where('name', '新原料')->sole();
        $this->assertTrue($ingredient->zh['strength_unverified']);
        $this->assertNull(Cocktail::sole()->abv);
        $this->assertNotContains('无酒精', Cocktail::sole()->preparation['flavors']);
        $this->putJson('/api/ingredients/' . $ingredient->id, ['name' => '新原料', 'strength' => 36])->assertNoContent();
        $this->assertFalse($ingredient->refresh()->zh['strength_unverified'] ?? false);
        $this->assertEquals(27, Cocktail::sole()->abv);
    }

    public function test_invalid_import_returns_validation_errors_without_creating_records(): void
    {
        $member = $this->setupBarMembership();
        $this->actingAs($member->user);
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $member->bar_id);
        $this->postJson('/api/import/cocktail', ['source' => '{'])->assertUnprocessable();
        $this->postJson('/api/import/cocktail', ['source' => ['name' => '缺少必要字段']])->assertUnprocessable();
        $this->assertDatabaseCount('cocktails', 0);
    }

    public function test_import_cocktail(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);

        $source = file_get_contents(base_path('tests/fixtures/external/recipe.json'));

        $response = $this->postJson('/api/import/cocktail', [
            'source' => $source,
            'duplicate_actions' => 'none',
        ]);

        $response->assertCreated();
        $response->assertHeader('Location');

        $this->assertDatabaseHas('cocktails', [
            'bar_id' => $membership->bar_id,
            'name' => 'Gin and Tonic',
            'author' => 'John Doe',
            'origin_bar' => 'Caffe Casoni',
            'year' => 1919,
        ]);
    }

    public function test_import_cocktail_overwrite_updates_metadata(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);

        $existing = Cocktail::factory()->for($membership->bar)->create([
            'name' => 'Gin and Tonic',
            'author' => 'Old Author',
            'origin_bar' => 'Old Bar',
            'year' => 1999,
        ]);

        $source = file_get_contents(base_path('tests/fixtures/external/recipe.json'));

        $response = $this->postJson('/api/import/cocktail', [
            'source' => $source,
            'duplicate_actions' => 'overwrite',
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('cocktails', [
            'id' => $existing->id,
            'author' => 'John Doe',
            'origin_bar' => 'Caffe Casoni',
            'year' => 1919,
        ]);
    }

    public function test_import_csv_ingredients_from_file(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);

        $source = file_get_contents(base_path('tests/fixtures/ingredients.csv'));

        $response = $this->postJson('/api/import/ingredients', [
            'source' => UploadedFile::fake()->createWithContent('import.csv', $source),
        ]);

        $response->assertSuccessful();

        $this->assertDatabaseCount('ingredients', 4);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Campari',
            'slug' => 'campari-' . $membership->bar_id,
            'strength' => 40,
            'description' => 'Bitter liquer',
            'origin' => 'Italy',
            'color' => null,
            'bar_id' => $membership->bar_id,
            'created_user_id' => $membership->user_id,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'gin',
            'slug' => 'gin-' . $membership->bar_id,
            'strength' => 23.3,
            'description' => null,
            'origin' => null,
            'color' => null,
            'bar_id' => $membership->bar_id,
            'created_user_id' => $membership->user_id,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'Whiskey',
            'slug' => 'whiskey-' . $membership->bar_id,
            'strength' => 0,
            'description' => null,
            'origin' => null,
            'color' => null,
            'bar_id' => $membership->bar_id,
            'created_user_id' => $membership->user_id,
        ]);
        $this->assertDatabaseHas('ingredients', [
            'name' => 'empty',
            'slug' => 'empty-' . $membership->bar_id,
            'strength' => 0,
            'description' => null,
            'origin' => null,
            'color' => null,
            'bar_id' => $membership->bar_id,
            'created_user_id' => $membership->user_id,
        ]);

        $response = $this->postJson('/api/import/ingredients', [
            'source' => UploadedFile::fake()->createWithContent('test.jpg', $source),
        ]);

        $response->assertUnprocessable();
    }

    public function test_import_scrapes_from_html_content(): void
    {
        Http::fake();

        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $membership->bar_id);

        // The fixture is actually different recipe to test that no external request is used
        $response = $this->postJson('/api/import/scrape', [
            'source' => 'https://punchdrink.com/recipes/prado/',
            'html_content' => file_get_contents(base_path('tests/fixtures/scraper-html-content.html')),
        ]);

        $response->assertSuccessful();
        $response->assertJsonPath('data.schema.name', 'Negroni');
    }
}
