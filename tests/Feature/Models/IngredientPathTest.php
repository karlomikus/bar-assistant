<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use Tests\TestCase;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use BarAssistant\Application\Ingredient\IngredientService;

class IngredientPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingredient_returns_descendants(): void
    {
        $bar = Bar::factory()->create();
        $spirits = Ingredient::factory()->create([
            'name' => 'Spirits',
            'bar_id' => $bar->id,
        ]);
        $gin = $this->addChild($spirits, 'Gin');
        $oldTomGin = $this->addChild($gin, 'Old tom gin');
        $oldTomGinSpecific = $this->addChild($oldTomGin, 'Specific old tom gin');
        $londonDry = $this->addChild($gin, 'London dry gin');
        $whiskey = Ingredient::factory()->create([
            'name' => 'Whiskey',
            'bar_id' => $bar->id,
        ]);
        $jd = $this->addChild($whiskey, 'Jack Daniels');

        $this->assertCount(4, $spirits->descendants);
        $this->assertCount(3, $gin->descendants);
        $this->assertCount(1, $oldTomGin->descendants);
        $this->assertCount(0, $oldTomGinSpecific->descendants);
        $this->assertCount(0, $londonDry->descendants);
        $this->assertCount(1, $whiskey->descendants);
        $this->assertCount(0, $jd->descendants);
    }

    public function test_ingredient_eager_loads_descendants(): void
    {
        $bar = Bar::factory()->create();
        $spirits = Ingredient::factory()->create(['bar_id' => $bar->id]);
        $gin = $this->addChild($spirits);
        $oldTomGin = $this->addChild($gin);
        $oldTomGinSpecific = $this->addChild($oldTomGin);

        $res = Ingredient::with('descendants')->where('id', 1)->get();
        $this->assertSame(3, $res->first()->descendants->count());

        $res = Ingredient::with('descendants')->where('id', 2)->get();
        $this->assertSame(2, $res->first()->descendants->count());
    }

    public function test_ingredient_returns_ancestors(): void
    {
        $bar = Bar::factory()->create();
        $spirits = Ingredient::factory()->create([
            'name' => 'Spirits',
            'bar_id' => $bar->id,
        ]);
        $gin = $this->addChild($spirits, 'Gin');
        $oldTomGin = $this->addChild($gin, 'Old tom gin');
        $oldTomGinSpecific = $this->addChild($oldTomGin, 'Specific old tom gin');
        $londonDry = $this->addChild($gin, 'London dry gin');
        $whiskey = Ingredient::factory()->create([
            'name' => 'Whiskey',
            'bar_id' => $bar->id,
        ]);
        $jd = $this->addChild($whiskey, 'Jack Daniels');

        $this->assertCount(0, $spirits->ancestors);
        $this->assertCount(1, $gin->ancestors);
        $this->assertCount(2, $oldTomGin->ancestors);
        $this->assertCount(3, $oldTomGinSpecific->ancestors);
        $this->assertCount(2, $londonDry->ancestors);
        $this->assertCount(1, $jd->ancestors);
        $this->assertCount(0, $whiskey->ancestors);
    }

    public function test_ingredient_creates_materialized_path_value_object(): void
    {
        $bar = Bar::factory()->create();
        $parentIngredient1 = Ingredient::factory()->for($bar)->create([
            'parent_ingredient_id' => null,
            'materialized_path' => null,
        ]);

        $empty = $parentIngredient1->getMaterializedPath();
        $this->assertSame([], $empty->toArray());

        $parentIngredient12 = Ingredient::factory()->for($bar)->create([
            'parent_ingredient_id' => $parentIngredient1->id,
            'materialized_path' => '1/',
        ]);

        $path12 = $parentIngredient12->getMaterializedPath();
        $this->assertSame([1], $path12->toArray());
    }

    public function test_ingredient_can_be_root(): void
    {
        $bar = Bar::factory()->create();
        $parentIngredient1 = Ingredient::factory()->for($bar)->create([
            'parent_ingredient_id' => null,
            'materialized_path' => null,
        ]);

        $this->assertTrue($parentIngredient1->isRoot());

        $parentIngredient12 = Ingredient::factory()->for($bar)->create([
            'parent_ingredient_id' => $parentIngredient1->id,
            'materialized_path' => '1/',
        ]);

        $this->assertFalse($parentIngredient12->isRoot());
    }

    public function test_ingredient_prints_path(): void
    {
        $bar = Bar::factory()->create();
        $spirits = Ingredient::factory()->for($bar)->create([
            'name' => 'Spirits',
            'parent_ingredient_id' => null,
            'materialized_path' => null,
        ]);
        $gin = Ingredient::factory()->for($bar)->create([
            'name' => 'Gin',
            'parent_ingredient_id' => $spirits->id,
            'materialized_path' => $spirits->id . '/',
        ]);
        $oldTomGin = Ingredient::factory()->for($bar)->create([
            'name' => 'Old tom gin',
            'parent_ingredient_id' => $gin->id,
            'materialized_path' => implode('/', [$spirits->id, $gin->id]) . '/',
        ]);
        $oldTomGinSpecific = Ingredient::factory()->for($bar)->create([
            'name' => 'Specific old tom gin',
            'parent_ingredient_id' => $oldTomGin->id,
            'materialized_path' => implode('/', [$spirits->id, $gin->id, $oldTomGin->id]) . '/',
        ]);

        $this->assertSame('Spirits > Gin > Old tom gin', $oldTomGinSpecific->getMaterializedPathAsString());
        $this->assertSame('Spirits > Gin', $oldTomGin->getMaterializedPathAsString());
        $this->assertSame('Spirits', $gin->getMaterializedPathAsString());
        $this->assertSame(null, $spirits->getMaterializedPathAsString());
    }

    public function test_ingredient_delete_updates_paths(): void
    {
        $bar = Bar::factory()->create();
        $spirits = Ingredient::factory()->create([
            'name' => 'Spirits',
            'bar_id' => $bar->id,
        ]);
        $gin = $this->addChild($spirits, 'Gin');
        $oldTomGin = $this->addChild($gin, 'Old Tom Gin');
        $oldTomGinSpecific = $this->addChild($oldTomGin, 'Old Tom Gin Specific');
        $londonDry = $this->addChild($gin, 'London Dry');

        resolve(IngredientService::class)->deleteIngredient($gin->id);

        $this->assertDatabaseMissing('ingredients', ['id' => $gin->id]);
        $this->assertDatabaseMissing('ingredients', ['parent_ingredient_id' => $gin->id]);
        $this->assertDatabaseHas('ingredients', ['id' => $spirits->id, 'parent_ingredient_id' => null]);
        $this->assertDatabaseHas('ingredients', ['id' => $spirits->id, 'materialized_path' => null]);
        $this->assertDatabaseHas('ingredients', ['id' => $oldTomGin->id, 'parent_ingredient_id' => null]);
        $this->assertDatabaseHas('ingredients', ['id' => $oldTomGin->id, 'materialized_path' => null]);
        $this->assertDatabaseHas('ingredients', ['id' => $oldTomGinSpecific->id, 'parent_ingredient_id' => $oldTomGin->id]);
        $this->assertDatabaseHas('ingredients', ['id' => $oldTomGinSpecific->id, 'materialized_path' => $oldTomGin->id . '/']);
    }

    private function addChild(Ingredient $parent, ?string $name = null): Ingredient
    {
        return Ingredient::factory()->create([
            ...($name !== null ? ['name' => $name] : []),
            'bar_id' => $parent->bar_id,
            'parent_ingredient_id' => $parent->id,
            'materialized_path' => ($parent->materialized_path ?? '') . $parent->id . '/',
        ]);
    }
}
