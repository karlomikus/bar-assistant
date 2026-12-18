<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\User;
use Kami\Cocktail\Models\Glass;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\BarMembership;
use Kami\Cocktail\Models\CocktailMethod;
use Kami\Cocktail\Models\CocktailWorkshop;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CocktailWorkshopControllerTest extends TestCase
{
    use RefreshDatabase;

    private BarMembership $barMembership;

    public function setUp(): void
    {
        parent::setUp();

        $this->barMembership = $this->setupBarMembership();
        $this->actingAs($this->barMembership->user);
    }

    private function createDraft(?string $name = 'My Draft'): CocktailWorkshop
    {
        $workshop = new CocktailWorkshop();
        $workshop->bar_id = $this->barMembership->bar_id;
        $workshop->bar_membership_id = $this->barMembership->id;
        $workshop->name = $name;
        $workshop->save();

        return $workshop;
    }

    private function makeIngredient(string $name, float $strength = 40.0): Ingredient
    {
        return Ingredient::factory()->for($this->barMembership->bar)->create([
            'name' => $name,
            'strength' => $strength,
        ]);
    }

    public function test_list_workshop_drafts_of_current_member(): void
    {
        $draft = $this->createDraft();
        $draft->ingredients()->createMany([
            ['ingredient_id' => $this->makeIngredient('Rye')->id, 'amount' => 45, 'units' => 'ml', 'sort' => 1],
        ]);
        $draft->iterations()->create(['version' => 1, 'ingredients_snapshot' => []]);
        $draft->iterations()->create(['version' => 2, 'ingredients_snapshot' => []]);

        // Another member's draft in the same bar must not be listed
        $otherMembership = BarMembership::factory()->recycle($this->barMembership->bar)->create();
        $foreign = new CocktailWorkshop();
        $foreign->bar_id = $this->barMembership->bar_id;
        $foreign->bar_membership_id = $otherMembership->id;
        $foreign->name = 'Foreign Draft';
        $foreign->save();

        // Draft in another bar must not be listed
        $this->createDraft('Other Bar Draft')->update(['bar_id' => BarMembership::factory()->create()->bar_id]);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);
        $response = $this->getJson('/api/cocktails/workshops');

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->has('data', 1)
                ->where('data.0.id', $draft->id)
                ->where('data.0.name', 'My Draft')
                ->where('data.0.iterations_count', 2)
                ->has('data.0.ingredients', 1)
                ->etc()
        );
    }

    public function test_index_requires_bar_header(): void
    {
        $this->getJson('/api/cocktails/workshops')->assertStatus(400);
    }

    public function test_store_creates_draft_with_ingredients(): void
    {
        $ingredient = $this->makeIngredient('Rye');

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);
        $response = $this->postJson('/api/cocktails/workshops', [
            'name' => 'My Riff',
            'notes' => 'Draft notes',
            'template_key' => 'sour',
            'ingredients' => [
                ['ingredient_id' => $ingredient->id, 'amount' => 45, 'units' => 'ml', 'sort' => 1],
                ['ingredient_id' => null, 'amount' => 15, 'units' => 'ml', 'sort' => 2],
            ],
        ]);

        $response->assertCreated();
        $this->assertNotEmpty($response->headers->get('Location'));

        $workshopId = (int) filter_var($response->headers->get('Location'), FILTER_SANITIZE_NUMBER_INT);

        $this->assertDatabaseHas('cocktail_workshops', [
            'id' => $workshopId,
            'bar_membership_id' => $this->barMembership->id,
            'name' => 'My Riff',
            'template_key' => 'sour',
        ]);
        $this->assertDatabaseHas('cocktail_workshop_ingredients', [
            'cocktail_workshop_id' => $workshopId,
            'ingredient_id' => $ingredient->id,
            'sort' => 1,
        ]);
        $this->assertDatabaseHas('cocktail_workshop_ingredients', [
            'cocktail_workshop_id' => $workshopId,
            'ingredient_id' => null,
        ]);
    }

    public function test_store_validates_payload(): void
    {
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);

        $this->postJson('/api/cocktails/workshops', ['notes' => 'no name'])->assertUnprocessable();
        $this->postJson('/api/cocktails/workshops', [
            'name' => 'X',
            'ingredients' => [['ingredient_id' => $this->makeIngredient('Rye')->id, 'units' => 'ml']],
        ])->assertUnprocessable();
    }

    public function test_show_returns_full_draft_resource(): void
    {
        $ingredient = $this->makeIngredient('Rye Whiskey');
        $method = CocktailMethod::factory()->for($this->barMembership->bar)->create();
        $glass = Glass::factory()->for($this->barMembership->bar)->create();

        $draft = $this->createDraft();
        $draft->update(['cocktail_method_id' => $method->id, 'glass_id' => $glass->id]);
        $draft->ingredients()->createMany([
            ['ingredient_id' => $ingredient->id, 'amount' => 45, 'units' => 'ml', 'sort' => 1],
        ]);
        $draft->iterations()->create([
            'version' => 1,
            'ingredients_snapshot' => [['ingredient_id' => $ingredient->id, 'ingredient_name' => 'Rye Whiskey', 'amount' => 45, 'units' => 'ml', 'sort' => 1, 'optional' => false]],
            'rating' => 4.5,
        ]);

        $response = $this->getJson('/api/cocktails/workshops/' . $draft->id);

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->where('data.id', $draft->id)
                ->where('data.name', 'My Draft')
                ->where('data.cocktail_method_id', $method->id)
                ->where('data.glass_id', $glass->id)
                ->where('data.template_key', null)
                ->where('data.ingredients.0.ingredient_id', $ingredient->id)
                ->where('data.ingredients.0.ingredient.name', 'Rye Whiskey')
                ->where('data.iterations.0.version', 1)
                ->where('data.iterations.0.rating', 4.5)
                ->where('data.iterations.0.ingredients_snapshot.0.ingredient_name', 'Rye Whiskey')
                ->where('data.access.can_edit', true)
                ->where('data.access.can_delete', true)
                ->etc()
        );
    }

    public function test_show_forbidden_for_other_member(): void
    {
        $draft = $this->createDraft();

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser);

        $this->getJson('/api/cocktails/workshops/' . $draft->id)->assertForbidden();
    }

    public function test_update_changes_draft_state(): void
    {
        $draft = $this->createDraft();
        $ingredient = $this->makeIngredient('Gin');

        $response = $this->putJson('/api/cocktails/workshops/' . $draft->id, [
            'name' => 'Renamed Draft',
            'notes' => 'Updated',
            'ingredients' => [
                ['ingredient_id' => $ingredient->id, 'amount' => 60, 'units' => 'ml', 'sort' => 1, 'optional' => true],
            ],
        ]);

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->where('data.name', 'Renamed Draft')
                ->where('data.notes', 'Updated')
                ->has('data.ingredients', 1)
                ->where('data.ingredients.0.optional', true)
                ->etc()
        );

        $this->assertDatabaseHas('cocktail_workshops', ['id' => $draft->id, 'name' => 'Renamed Draft']);
    }

    public function test_delete_removes_draft(): void
    {
        $draft = $this->createDraft();

        $this->deleteJson('/api/cocktails/workshops/' . $draft->id)->assertNoContent();

        $this->assertDatabaseMissing('cocktail_workshops', ['id' => $draft->id]);
    }

    public function test_store_iteration_logs_snapshot_with_metrics(): void
    {
        $ingredient = $this->makeIngredient('Rye', strength: 40.0);
        $draft = $this->createDraft();
        $draft->ingredients()->createMany([
            ['ingredient_id' => $ingredient->id, 'amount' => 40, 'units' => 'ml', 'sort' => 1],
        ]);

        $response = $this->postJson('/api/cocktails/workshops/' . $draft->id . '/iterations', [
            'tasting_notes' => 'First trial',
            'rating' => 3.5,
        ]);

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->has('data.iterations', 1)
                ->where('data.iterations.0.version', 1)
                ->where('data.iterations.0.tasting_notes', 'First trial')
                ->where('data.iterations.0.rating', fn ($v) => abs((float) $v - 3.5) < 0.001)
                ->where('data.iterations.0.volume_ml', fn ($v) => abs((float) $v - 40.0) < 0.001)
                ->where('data.iterations.0.ingredients_snapshot.0.ingredient_name', 'Rye')
                ->etc()
        );
    }

    public function test_store_iteration_validates_rating_steps(): void
    {
        $draft = $this->createDraft();

        $this->postJson('/api/cocktails/workshops/' . $draft->id . '/iterations', [
            'rating' => 3.3,
        ])->assertUnprocessable();

        $this->postJson('/api/cocktails/workshops/' . $draft->id . '/iterations', [
            'rating' => 6.0,
        ])->assertUnprocessable();
    }

    public function test_update_and_delete_iteration(): void
    {
        $draft = $this->createDraft();
        $draft->iterations()->create(['version' => 1, 'ingredients_snapshot' => [], 'tasting_notes' => 'First']);

        $this->putJson('/api/cocktails/workshops/' . $draft->id . '/iterations/1', [
            'tasting_notes' => 'Edited',
            'rating' => 4.0,
        ])->assertOk();

        $this->assertDatabaseHas('cocktail_workshop_iterations', [
            'cocktail_workshop_id' => $draft->id,
            'version' => 1,
            'tasting_notes' => 'Edited',
            'rating' => 4.0,
        ]);

        $this->deleteJson('/api/cocktails/workshops/' . $draft->id . '/iterations/1')->assertNoContent();

        $this->assertDatabaseMissing('cocktail_workshop_iterations', ['cocktail_workshop_id' => $draft->id]);
    }

    public function test_analyze_returns_metrics_similar_and_suggestions(): void
    {
        $rye = $this->makeIngredient('Rye Whiskey', strength: 40.0);
        $sweetVermouth = $this->makeIngredient('Sweet Vermouth', strength: 18.0);
        $bitters = $this->makeIngredient('Angostura Bitters', strength: 44.7);

        // An existing cocktail sharing the rye + vermouth base
        $candidate = Cocktail::factory()->for($this->barMembership->bar)->create(['name' => 'Manhattan']);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($rye, 'ingredient')->create(['sort' => 1, 'optional' => false, 'amount' => 60, 'units' => 'ml', 'amount_max' => null, 'note' => null]);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($sweetVermouth, 'ingredient')->create(['sort' => 2, 'optional' => false, 'amount' => 30, 'units' => 'ml', 'amount_max' => null, 'note' => null]);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($bitters, 'ingredient')->create(['sort' => 3, 'optional' => false, 'amount' => 2, 'units' => 'dash', 'amount_max' => null, 'note' => null]);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);
        $response = $this->postJson('/api/cocktails/workshops/analyze', [
            'ingredients' => [
                ['ingredient_id' => $rye->id, 'amount' => 60, 'units' => 'ml', 'sort' => 1],
                ['ingredient_id' => $sweetVermouth->id, 'amount' => 30, 'units' => 'ml', 'sort' => 2],
            ],
            'similar_limit' => 5,
            'suggestions_limit' => 10,
        ]);

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->where('data.metrics.volume_ml', fn ($v) => abs((float) $v - 90.0) < 0.001)
                ->where('data.metrics.diluted_volume_ml', fn ($v) => abs((float) $v - 90.0) < 0.001)
                ->where('data.metrics.abv', null)
                ->has('data.metrics.ratio_bar', 2)
                ->has('data.similar_cocktails', 1)
                ->where('data.similar_cocktails.0.cocktail_id', $candidate->id)
                ->has('data.similar_cocktails.0.missing_from_draft', 1)
                ->where('data.suggested_ingredients.0.ingredient_id', $bitters->id)
                ->where('data.suggested_ingredients.0.typical_units', 'ml')
                ->etc()
        );
    }

    public function test_analyze_with_method_returns_abv(): void
    {
        $gin = $this->makeIngredient('Gin', strength: 40.0);
        $method = CocktailMethod::factory()->for($this->barMembership->bar)->create(['dilution_percentage' => 20]);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);
        $response = $this->postJson('/api/cocktails/workshops/analyze', [
            'cocktail_method_id' => $method->id,
            'ingredients' => [
                ['ingredient_id' => $gin->id, 'amount' => 60, 'units' => 'ml', 'sort' => 1],
            ],
        ]);

        $response->assertOk();
        // 60 ml @ 40% diluted by 20% -> 72 ml, abv = 24/72 = 33.33
        // Calories are computed from the rounded ABV value
        $response->assertJsonPath('data.metrics.abv', fn ($v) => abs((float) $v - 33.33) < 0.01);
        $response->assertJsonPath('data.metrics.diluted_volume_ml', fn ($v) => abs((float) $v - 72.0) < 0.001);
        $response->assertJsonPath('data.metrics.calories', (int) floor(72.0 * (33.33 / 100) * 7));
    }

    public function test_analyze_only_bar_shelf_filters_suggestions(): void
    {
        $gin = $this->makeIngredient('Gin', strength: 40.0);
        $stocked = $this->makeIngredient('Tonic', strength: 0.0);
        $unstocked = $this->makeIngredient('Cucumber', strength: 0.0);

        $candidate = Cocktail::factory()->for($this->barMembership->bar)->create(['name' => 'G&T']);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($gin, 'ingredient')->create(['sort' => 1, 'optional' => false, 'amount' => 60, 'units' => 'ml', 'amount_max' => null, 'note' => null]);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($stocked, 'ingredient')->create(['sort' => 2, 'optional' => false, 'amount' => 120, 'units' => 'ml', 'amount_max' => null, 'note' => null]);
        \Kami\Cocktail\Models\CocktailIngredient::factory()->for($candidate, 'cocktail')->for($unstocked, 'ingredient')->create(['sort' => 3, 'optional' => false, 'amount' => 3, 'units' => 'slice', 'amount_max' => null, 'note' => null]);

        // Stock tonic in the bar shelf
        \Kami\Cocktail\Models\BarIngredient::factory()->for($this->barMembership->bar)->for($stocked, 'ingredient')->create();

        $payload = [
            'ingredients' => [
                ['ingredient_id' => $gin->id, 'amount' => 60, 'units' => 'ml', 'sort' => 1],
            ],
        ];

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);

        $all = $this->postJson('/api/cocktails/workshops/analyze', $payload);
        $all->assertOk();
        $all->assertJson(
            fn (AssertableJson $json) =>
            $json->has('data.suggested_ingredients', 2)->etc()
        );

        $shelfOnly = $this->postJson('/api/cocktails/workshops/analyze', $payload + ['only_bar_shelf' => true]);
        $shelfOnly->assertOk();
        $shelfOnly->assertJson(
            fn (AssertableJson $json) =>
            $json->has('data.suggested_ingredients', 1)
                ->where('data.suggested_ingredients.0.ingredient_id', $stocked->id)
                ->etc()
        );
    }

    public function test_promote_creates_cocktail_and_links_draft(): void
    {
        $ingredient = $this->makeIngredient('Rye', strength: 40.0);
        $draft = $this->createDraft('My Negroni Riff');
        $draft->update(['notes' => 'Draft notes']);
        $draft->ingredients()->createMany([
            ['ingredient_id' => $ingredient->id, 'amount' => 45, 'units' => 'ml', 'sort' => 1],
        ]);

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);
        $response = $this->postJson('/api/cocktails/workshops/' . $draft->id . '/promote');

        $response->assertCreated();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json->has('data.id')->has('data.slug')->etc()
        );

        $cocktailId = $response->json('data.id');
        $cocktail = Cocktail::find($cocktailId);

        $this->assertNotNull($cocktail);
        $this->assertSame('My Negroni Riff', $cocktail->name);
        $this->assertSame('Draft notes', $cocktail->description);
        $this->assertSame($this->barMembership->bar_id, $cocktail->bar_id);
        $this->assertSame(1, $cocktail->ingredients()->count());
        $this->assertStringContainsString('45 ml', $cocktail->instructions);

        $this->assertDatabaseHas('cocktail_workshops', [
            'id' => $draft->id,
            'promoted_cocktail_id' => $cocktailId,
        ]);
    }

    public function test_promote_twice_updates_the_link(): void
    {
        $draft = $this->createDraft();

        $this->withHeader('Bar-Assistant-Bar-Id', (string) $this->barMembership->bar_id);

        $first = $this->postJson('/api/cocktails/workshops/' . $draft->id . '/promote');
        $first->assertCreated();
        $second = $this->postJson('/api/cocktails/workshops/' . $draft->id . '/promote');
        $second->assertCreated();

        $this->assertSame($second->json('data.id'), (int) $draft->fresh()->promoted_cocktail_id);
    }
}
