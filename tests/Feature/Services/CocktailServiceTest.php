<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use Tests\TestCase;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\ComplexIngredient;
use Kami\Cocktail\Services\CocktailService;
use Kami\Cocktail\Models\CocktailIngredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kami\Cocktail\Models\CocktailIngredientSubstitute;

class CocktailServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_gets_cocktails_that_can_be_made_with_ingredients(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $ingredient1 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient2 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient3 = Ingredient::factory()->for($membership->bar)->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient1)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient1)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient2)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient3)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => true])
                    ->for($ingredient2)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient3)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Ingredient::factory()->for($membership->bar)->count(10)->create();
        Cocktail::factory()->recycle($membership->bar)->count(10)->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$ingredient1->id, $ingredient3->id], $membership->bar_id);

        $this->assertSame([1, 3, 4], $cocktails->toArray());
    }

    public function test_gets_cocktails_that_can_be_made_with_substitute_ingredients(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $ingredient1 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient2 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient3 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient4 = Ingredient::factory()->for($membership->bar)->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient1)
                    ->has(CocktailIngredientSubstitute::factory()->for($ingredient2), 'substitutes')
                    ->has(CocktailIngredientSubstitute::factory()->for($ingredient4), 'substitutes')
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient3)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Ingredient::factory()->for($membership->bar)->count(10)->create();
        Cocktail::factory()->recycle($membership->bar)->count(10)->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$ingredient2->id, $ingredient3->id], $membership->bar_id);

        $this->assertSame([1], $cocktails->toArray());
    }

    public function test_correctly_counts_substitutes_match(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $ingredient1 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient2 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient3 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient4 = Ingredient::factory()->for($membership->bar)->create();
        $ingredient5 = Ingredient::factory()->for($membership->bar)->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient1)
                    ->has(CocktailIngredientSubstitute::factory()->for($ingredient2), 'substitutes')
                    ->has(CocktailIngredientSubstitute::factory()->for($ingredient5), 'substitutes')
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient3)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ingredient4)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Ingredient::factory()->for($membership->bar)->count(10)->create();
        Cocktail::factory()->recycle($membership->bar)->count(10)->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$ingredient2->id, $ingredient3->id, $ingredient5->id], $membership->bar_id);

        $this->assertCount(0, $cocktails->toArray());
    }

    public function test_gets_cocktails_that_can_be_made_with_complex_ingredients(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $whiskey = Ingredient::factory()->for($membership->bar)->create();
        $gin = Ingredient::factory()->for($membership->bar)->create();
        $lemonJuicePart1 = Ingredient::factory()->for($membership->bar)->create();
        $lemonJuicePart2 = Ingredient::factory()->for($membership->bar)->create();
        $lemonJuicePart3 = Ingredient::factory()->for($membership->bar)->create();
        $lemonJuice = Ingredient::factory()
            ->for($membership->bar)
            ->has(ComplexIngredient::factory()->for($lemonJuicePart1), 'ingredientParts')
            ->has(ComplexIngredient::factory()->for($lemonJuicePart2), 'ingredientParts')
            ->has(ComplexIngredient::factory()->for($lemonJuicePart3), 'ingredientParts')
            ->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($gin)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($lemonJuice)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Cocktail::factory()
            ->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($whiskey)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($lemonJuice)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        Ingredient::factory()->for($membership->bar)->count(10)->create();
        Cocktail::factory()->recycle($membership->bar)->count(10)->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$gin->id, $lemonJuicePart1->id, $lemonJuicePart2->id, $lemonJuicePart3->id], $membership->bar_id);

        $this->assertSame([1], $cocktails->toArray());
    }

    /** legacy test, before ingredient taxonomies */
    public function test_gets_cocktails_that_can_be_made_with_ingredients_include_parent_ingredients(): void
    {
        $membership = $this->setupBarMembership();

        $parentIngredient = Ingredient::factory()->for($membership->bar)->create();
        $subIngredient = Ingredient::factory()->for($membership->bar)->create(['parent_ingredient_id' => $parentIngredient->id]);
        $cocktail = Cocktail::factory()->for($membership->bar)->has(
            CocktailIngredient::factory()
                ->state(['optional' => false])
                ->for($parentIngredient)
                ->recycle($membership->bar),
            'ingredients'
        )->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$subIngredient->id], $membership->bar_id, null, true);

        $this->assertSame([$cocktail->id], $cocktails->toArray());
    }

    public function test_fetch_similar_cocktails(): void
    {
        $membership = $this->setupBarMembership();

        $gin = Ingredient::factory()->for($membership->bar)->create();
        $bourbon = Ingredient::factory()->for($membership->bar)->create();
        $campari = Ingredient::factory()->for($membership->bar)->create();
        $vermouth = Ingredient::factory()->for($membership->bar)->create();

        $negroni = Cocktail::factory()->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($vermouth)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($campari)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($gin)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        $boulvardier = Cocktail::factory()->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($vermouth)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($campari)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($bourbon)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getSimilarCocktails($boulvardier);

        $this->assertSame($negroni->id, $cocktails[0]);
    }

    public function test_gets_cocktails_that_can_be_made_with_variants(): void
    {
        $membership = $this->setupBarMembership();

        $ing1 = Ingredient::factory()->for($membership->bar)->create();
        $ing12 = Ingredient::factory()->for($membership->bar)->create([
            'bar_id' => $membership->bar_id,
            'parent_ingredient_id' => $ing1->id,
            'materialized_path' => $ing1->id . '/',
        ]);
        $ing123 = Ingredient::factory()->for($membership->bar)->create([
            'bar_id' => $membership->bar_id,
            'parent_ingredient_id' => $ing12->id,
            'materialized_path' => $ing1->id . '/' . $ing12->id . '/',
        ]);

        $cocktail = Cocktail::factory()->for($membership->bar)->has(
            CocktailIngredient::factory()
                ->state(['optional' => false])
                ->for($ing1)
                ->recycle($membership->bar),
            'ingredients'
        )->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$ing123->id], $membership->bar_id, null, true);

        $this->assertSame([$cocktail->id], $cocktails->toArray());
    }

    public function test_gets_cocktails_that_can_be_ignores_variants_for_specified_ingredient(): void
    {
        $membership = $this->setupBarMembership();

        $ing1 = Ingredient::factory()->for($membership->bar)->create();
        $ing12 = Ingredient::factory()->for($membership->bar)->create([
            'bar_id' => $membership->bar_id,
            'parent_ingredient_id' => $ing1->id,
            'materialized_path' => $ing1->id . '/',
        ]);
        $ing123 = Ingredient::factory()->for($membership->bar)->create([
            'bar_id' => $membership->bar_id,
            'parent_ingredient_id' => $ing12->id,
            'materialized_path' => $ing1->id . '/' . $ing12->id . '/',
        ]);

        Cocktail::factory()->for($membership->bar)
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false, 'is_specified' => true])
                    ->for($ing1)
                    ->recycle($membership->bar),
                'ingredients'
            )
            ->has(
                CocktailIngredient::factory()
                    ->state(['optional' => false])
                    ->for($ing12)
                    ->recycle($membership->bar),
                'ingredients'
            )
        ->create();

        $repository = resolve(CocktailService::class);
        $cocktails = $repository->getCocktailsByIngredients([$ing123->id], $membership->bar_id, null, true);

        $this->assertSame([], $cocktails->toArray());
    }
}
