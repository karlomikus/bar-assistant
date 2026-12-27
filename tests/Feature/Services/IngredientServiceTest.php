<?php

declare(strict_types=1);

namespace Tests\Feature\Services;

use Tests\TestCase;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\UserIngredient;
use Kami\Cocktail\Models\TasteDescriptor;
use Kami\Cocktail\Models\ComplexIngredient;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Services\IngredientService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kami\Cocktail\Models\CocktailIngredientSubstitute;

class IngredientServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_ingredients_for_possible_cocktails_with_empty_shelf(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $vodka = Ingredient::factory()->for($membership->bar)->create(['name' => 'Vodka']);
        $gin = Ingredient::factory()->for($membership->bar)->create(['name' => 'Gin', 'zh' => ['name' => '金酒']]);
        $limeJuice = Ingredient::factory()->for($membership->bar)->create(['name' => 'Lime Juice']);
        $tonic = Ingredient::factory()->for($membership->bar)->create(['name' => 'Tonic Water']);
        Ingredient::factory()->for($membership->bar)->create(['name' => 'Unused Ingredient']);

        // Cocktail 1: Vodka + Lime Juice
        $cocktail1 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Vodka Lime']);
        CocktailIngredient::factory()->for($cocktail1, 'cocktail')->for($vodka, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail1, 'cocktail')->for($limeJuice, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 2: Gin + Lime Juice
        $cocktail2 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Gin Lime']);
        CocktailIngredient::factory()->for($cocktail2, 'cocktail')->for($gin, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail2, 'cocktail')->for($limeJuice, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 3: Gin + Tonic
        $cocktail3 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Gin Tonic']);
        CocktailIngredient::factory()->for($cocktail3, 'cocktail')->for($gin, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail3, 'cocktail')->for($tonic, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        $service = resolve(IngredientService::class);
        $results = $service->getIngredientsOrderedByUnlockedCocktails($membership->bar_id, []);

        $this->assertNotEmpty($results);

        // Lime Juice and Gin both appear in 2 cocktails; Gin sorts first by name among ties
        $this->assertEquals($gin->id, $results[0]->id);
        $this->assertSame('金酒', $results[0]->name_zh);
        $this->assertEquals(2, $results[0]->potential_cocktails);

        $this->assertEquals($limeJuice->id, $results[1]->id);
        $this->assertEquals(2, $results[1]->potential_cocktails);

        $this->assertEquals($tonic->id, $results[2]->id);
        $this->assertEquals(1, $results[2]->potential_cocktails);

        $this->assertEquals($vodka->id, $results[3]->id);
        $this->assertEquals(1, $results[3]->potential_cocktails);

        // Unused ingredients must not appear
        $this->assertCount(4, $results);
    }

    public function test_get_ingredients_for_possible_cocktails(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        // Create ingredients
        $ingredient1 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Vodka']);
        $ingredient2 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Gin']);
        $ingredient3 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Rum']);
        $ingredient4 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Tequila']);
        $ingredient5 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Lime Juice']);
        $ingredient6 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Simple Syrup']);
        $ingredient7 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Triple Sec']);
        $ingredient8 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Tonic Water']);

        // Create cocktails with different ingredient combinations
        // Cocktail 1: Uses ingredient1 (in shelf) + ingredient5 (not in shelf)
        $cocktail1 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Vodka Lime']);
        CocktailIngredient::factory()->for($cocktail1, 'cocktail')->for($ingredient1, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail1, 'cocktail')->for($ingredient5, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 2: Uses ingredient1 (in shelf) + ingredient5 (not in shelf)
        $cocktail2 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Vodka Lime Special']);
        CocktailIngredient::factory()->for($cocktail2, 'cocktail')->for($ingredient1, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail2, 'cocktail')->for($ingredient5, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 3: Uses ingredient2 (in shelf) + ingredient5 (not in shelf)
        $cocktail3 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Gin Lime']);
        CocktailIngredient::factory()->for($cocktail3, 'cocktail')->for($ingredient2, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail3, 'cocktail')->for($ingredient5, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 4: Uses ingredient1 (in shelf) + ingredient6 (not in shelf)
        $cocktail4 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Vodka Simple']);
        CocktailIngredient::factory()->for($cocktail4, 'cocktail')->for($ingredient1, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail4, 'cocktail')->for($ingredient6, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // Cocktail 5: Uses ingredient7 (not in shelf) + ingredient8 (not in shelf)
        $cocktail5 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Triple Sec Tonic']);
        CocktailIngredient::factory()->for($cocktail5, 'cocktail')->for($ingredient7, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail5, 'cocktail')->for($ingredient8, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // User has ingredient1 (Vodka) and ingredient2 (Gin) in their shelf
        UserIngredient::factory()->for($membership)->for($ingredient1)->create();
        UserIngredient::factory()->for($membership)->for($ingredient2)->create();

        $service = resolve(IngredientService::class);
        $results = $service->getIngredientsOrderedByUnlockedCocktails($membership->bar_id, [$ingredient1->id, $ingredient2->id]);

        // ingredient5 (Lime Juice) is missing from 3 cocktails (cocktail1, cocktail2, cocktail3)
        // ingredient6/7/8 are each missing from 1 cocktail

        $this->assertIsArray($results);
        $this->assertNotEmpty($results);

        $limeJuiceResult = collect($results)->firstWhere('id', $ingredient5->id);
        $this->assertNotNull($limeJuiceResult);
        $this->assertEquals('Lime Juice', $limeJuiceResult->name);
        $this->assertEquals(3, $limeJuiceResult->potential_cocktails);

        $simpleSyrupResult = collect($results)->firstWhere('id', $ingredient6->id);
        $this->assertNotNull($simpleSyrupResult);
        $this->assertEquals('Simple Syrup', $simpleSyrupResult->name);
        $this->assertEquals(1, $simpleSyrupResult->potential_cocktails);

        $tripleSecResult = collect($results)->firstWhere('id', $ingredient7->id);
        $this->assertNotNull($tripleSecResult);
        $this->assertEquals(1, $tripleSecResult->potential_cocktails);

        $tonicResult = collect($results)->firstWhere('id', $ingredient8->id);
        $this->assertNotNull($tonicResult);
        $this->assertEquals(1, $tonicResult->potential_cocktails);

        // Ordered by potential_cocktails DESC
        $this->assertEquals($ingredient5->id, $results[0]->id);
        $this->assertEquals(3, $results[0]->potential_cocktails);
    }

    public function test_get_ingredients_for_possible_cocktails_with_complex_ingredients(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        // Create base ingredients
        $ingredient1 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Base Spirit']);
        $ingredient2 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Part A']);
        $ingredient3 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Part B']);
        $ingredient4 = Ingredient::factory()->for($membership->bar)->create(['name' => 'Mixer']);

        // Create complex ingredient made from Part A and Part B
        $complexIngredient = Ingredient::factory()->for($membership->bar)->create(['name' => 'Complex Mix']);
        ComplexIngredient::factory()->for($ingredient2, 'ingredient')->for($complexIngredient, 'mainIngredient')->create();
        ComplexIngredient::factory()->for($ingredient3, 'ingredient')->for($complexIngredient, 'mainIngredient')->create();

        // Create a cocktail that uses the complex ingredient
        $cocktail = Cocktail::factory()->for($membership->bar)->create(['name' => 'Complex Cocktail']);
        CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($ingredient1, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($complexIngredient, 'ingredient')->create(['sort' => 2, 'optional' => false]);

        // User has base spirit, Part A, and Part B (which means they can make the complex ingredient)
        UserIngredient::factory()->for($membership)->for($ingredient1)->create();
        UserIngredient::factory()->for($membership)->for($ingredient2)->create();
        UserIngredient::factory()->for($membership)->for($ingredient3)->create();

        $service = resolve(IngredientService::class);
        $results = $service->getIngredientsOrderedByUnlockedCocktails(
            $membership->bar_id,
            [$ingredient1->id, $ingredient2->id, $ingredient3->id]
        );

        // The complex ingredient should NOT appear in results because the user can already make it
        // from Part A and Part B that they have
        $complexResult = collect($results)->firstWhere('id', $complexIngredient->id);
        $this->assertNull($complexResult);
    }

    public function test_get_ingredients_for_possible_cocktails_only_returns_bar_ingredients(): void
    {
        $membership1 = $this->setupBarMembership();
        $membership2 = $this->setupBarMembership();

        // Create ingredients in bar 1
        $bar1Ingredient1 = Ingredient::factory()->for($membership1->bar)->create(['name' => 'Bar 1 Spirit']);
        $bar1Ingredient2 = Ingredient::factory()->for($membership1->bar)->create(['name' => 'Bar 1 Mixer']);

        // Create ingredients in bar 2
        $bar2Ingredient1 = Ingredient::factory()->for($membership2->bar)->create(['name' => 'Bar 2 Spirit']);
        $bar2Ingredient2 = Ingredient::factory()->for($membership2->bar)->create(['name' => 'Bar 2 Mixer']);

        // Create cocktails in both bars
        $bar1Cocktail = Cocktail::factory()->for($membership1->bar)->create();
        CocktailIngredient::factory()->for($bar1Cocktail, 'cocktail')->for($bar1Ingredient1, 'ingredient')->create(['optional' => false]);
        CocktailIngredient::factory()->for($bar1Cocktail, 'cocktail')->for($bar1Ingredient2, 'ingredient')->create(['optional' => false]);

        $bar2Cocktail = Cocktail::factory()->for($membership2->bar)->create();
        CocktailIngredient::factory()->for($bar2Cocktail, 'cocktail')->for($bar2Ingredient1, 'ingredient')->create(['optional' => false]);
        CocktailIngredient::factory()->for($bar2Cocktail, 'cocktail')->for($bar2Ingredient2, 'ingredient')->create(['optional' => false]);

        $service = resolve(IngredientService::class);
        $results = $service->getIngredientsOrderedByUnlockedCocktails($membership1->bar_id, [$bar1Ingredient1->id]);

        // Should only return ingredients from bar 1
        $resultIds = collect($results)->pluck('id')->toArray();
        $this->assertContains($bar1Ingredient2->id, $resultIds);
        $this->assertNotContains($bar2Ingredient1->id, $resultIds);
        $this->assertNotContains($bar2Ingredient2->id, $resultIds);
    }

    public function test_get_ingredients_for_possible_cocktails_matches_descendant_ingredients_for_unspecified_requirements(): void
    {
        $membership = $this->setupBarMembership();
        $this->actingAs($membership->user);

        $baseSpirit = Ingredient::factory()->for($membership->bar)->create(['name' => 'Base Spirit']);
        $citrus = Ingredient::factory()->for($membership->bar)->create(['name' => 'Citrus']);
        $limeJuice = Ingredient::factory()->for($membership->bar)->create([
            'name' => 'Lime Juice',
            'parent_ingredient_id' => $citrus->id,
        ]);
        $simpleSyrup = Ingredient::factory()->for($membership->bar)->create(['name' => 'Simple Syrup']);

        $service = resolve(IngredientService::class);
        $service->rebuildMaterializedPath($membership->bar_id);

        $cocktail = Cocktail::factory()->for($membership->bar)->create(['name' => 'Citrus Sour']);
        CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($baseSpirit, 'ingredient')->create(['sort' => 1, 'optional' => false]);
        CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($citrus, 'ingredient')->create([
            'sort' => 2,
            'optional' => false,
            'is_specified' => false,
        ]);
        CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($simpleSyrup, 'ingredient')->create(['sort' => 3, 'optional' => false]);

        UserIngredient::factory()->for($membership)->for($baseSpirit)->create();
        UserIngredient::factory()->for($membership)->for($limeJuice)->create();

        $results = $service->getIngredientsOrderedByUnlockedCocktails($membership->bar_id, [$baseSpirit->id, $limeJuice->id]);

        $simpleSyrupResult = collect($results)->firstWhere('id', $simpleSyrup->id);
        $this->assertNotNull($simpleSyrupResult);
        $this->assertEquals(1, $simpleSyrupResult->potential_cocktails);

        $citrusResult = collect($results)->firstWhere('id', $citrus->id);
        $this->assertNull($citrusResult);
    }

    public function test_get_similar_ingredient_candidates_excludes_other_bar_ingredients(): void
    {
        $membership = $this->setupBarMembership();
        $otherBarMembership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference']);
        $sameBarTwin = Ingredient::factory()->for($membership->bar)->create(['name' => 'Same Bar Twin']);
        $otherBarTwin = Ingredient::factory()->for($otherBarMembership->bar)->create(['name' => 'Other Bar Twin']);

        $descriptor = TasteDescriptor::factory()->create();
        $reference->tasteDescriptors()->attach($descriptor->id);
        $sameBarTwin->tasteDescriptors()->attach($descriptor->id);
        $otherBarTwin->tasteDescriptors()->attach($descriptor->id);

        $service = resolve(IngredientService::class);
        $candidateIds = $service->getSimilarIngredientCandidates($reference)->pluck('id');

        $this->assertContains($sameBarTwin->id, $candidateIds);
        $this->assertNotContains($otherBarTwin->id, $candidateIds);
        $this->assertNotContains($reference->id, $candidateIds);
    }

    public function test_get_similar_ingredient_candidates_excludes_ancestors_and_descendants(): void
    {
        $membership = $this->setupBarMembership();

        $parent = Ingredient::factory()->for($membership->bar)->create(['name' => 'Parent']);
        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'parent_ingredient_id' => $parent->id]);
        $child = Ingredient::factory()->for($membership->bar)->create(['name' => 'Child', 'parent_ingredient_id' => $reference->id]);
        $sibling = Ingredient::factory()->for($membership->bar)->create(['name' => 'Sibling', 'parent_ingredient_id' => $parent->id]);

        $descriptor = TasteDescriptor::factory()->create();
        foreach ([$parent, $reference, $child, $sibling] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $service = resolve(IngredientService::class);
        $service->rebuildMaterializedPath($membership->bar_id);

        $candidateIds = $service->getSimilarIngredientCandidates($reference)->pluck('id');

        $this->assertNotContains($parent->id, $candidateIds);
        $this->assertNotContains($child->id, $candidateIds);
        $this->assertNotContains($reference->id, $candidateIds);
        // Sibling shares parent and descriptor, so it must stay a candidate
        $this->assertContains($sibling->id, $candidateIds);
    }

    public function test_get_similar_ingredient_candidates_excludes_unrelated_ingredients(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'distillery' => 'Ref Distillery']);
        $relatedByDistillery = Ingredient::factory()->for($membership->bar)->create(['name' => 'Related', 'distillery' => 'Ref Distillery']);
        $unrelated = Ingredient::factory()->for($membership->bar)->create(['name' => 'Unrelated', 'distillery' => 'Other Distillery']);

        $service = resolve(IngredientService::class);
        $candidateIds = $service->getSimilarIngredientCandidates($reference)->pluck('id');

        $this->assertContains($relatedByDistillery->id, $candidateIds);
        $this->assertNotContains($unrelated->id, $candidateIds);
    }

    public function test_get_similar_ingredient_candidates_includes_substitution_links_in_both_directions(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference']);
        $substituteForReference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Substitute For Reference']);
        $substitutedByReference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Substituted By Reference']);

        // Forward: substitute ingredient replaces the reference in a recipe
        $cocktail1 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Forward Cocktail']);
        $cocktailIngredient1 = CocktailIngredient::factory()->for($cocktail1, 'cocktail')->for($reference, 'ingredient')->create(['optional' => false]);
        CocktailIngredientSubstitute::factory()->for($cocktailIngredient1, 'cocktailIngredient')->for($substituteForReference, 'ingredient')->create();

        // Reverse: the reference replaces the other ingredient in a recipe
        $cocktail2 = Cocktail::factory()->for($membership->bar)->create(['name' => 'Reverse Cocktail']);
        $cocktailIngredient2 = CocktailIngredient::factory()->for($cocktail2, 'cocktail')->for($substitutedByReference, 'ingredient')->create(['optional' => false]);
        CocktailIngredientSubstitute::factory()->for($cocktailIngredient2, 'cocktailIngredient')->for($reference, 'ingredient')->create();

        $service = resolve(IngredientService::class);
        $candidateIds = $service->getSimilarIngredientCandidates($reference)->pluck('id');

        $this->assertContains($substituteForReference->id, $candidateIds);
        $this->assertContains($substitutedByReference->id, $candidateIds);
    }

    public function test_get_similar_ingredients_ranks_by_shared_descriptor_count(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $closeMatch = Ingredient::factory()->for($membership->bar)->create(['name' => 'Close Match', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $distantMatch = Ingredient::factory()->for($membership->bar)->create(['name' => 'Distant Match', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);

        $sharedDescriptorIds = [];
        foreach (['Floral', 'Sweet', 'Smoky', 'Herbal', 'Unique Ref'] as $descriptorName) {
            $descriptor = $this->createTasteDescriptor($descriptorName);
            $reference->tasteDescriptors()->attach($descriptor->id);
            $sharedDescriptorIds[] = $descriptor->id;
        }

        // Close match shares 4 of the reference's 5 descriptors
        foreach (array_slice($sharedDescriptorIds, 0, 4) as $descriptorId) {
            $closeMatch->tasteDescriptors()->attach($descriptorId);
        }
        // Distant match shares only 1
        $distantMatch->tasteDescriptors()->attach($sharedDescriptorIds[0]);

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$closeMatch->id, $distantMatch->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_descriptor_signal_ties_for_descriptor_rich_candidates(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        // "A" sorts after "B" so the deterministic name tie-break must decide
        $candidateA = Ingredient::factory()->for($membership->bar)->create(['name' => 'Zulu Zest', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $candidateB = Ingredient::factory()->for($membership->bar)->create(['name' => 'Alpha Aroma', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);

        $sharedDescriptorIds = [];
        foreach (['Floral', 'Sweet', 'Smoky', 'Herbal', 'Unique Ref'] as $descriptorName) {
            $descriptor = $this->createTasteDescriptor($descriptorName);
            $reference->tasteDescriptors()->attach($descriptor->id);
            $sharedDescriptorIds[] = $descriptor->id;
        }

        // Both candidates share 4 of the reference's 5 descriptors
        foreach (array_slice($sharedDescriptorIds, 0, 4) as $descriptorId) {
            $candidateA->tasteDescriptors()->attach($descriptorId);
            $candidateB->tasteDescriptors()->attach($descriptorId);
        }

        // Candidate B is descriptor-rich: 16 additional descriptors of its own
        for ($i = 1; $i <= 16; $i++) {
            $candidateB->tasteDescriptors()->attach($this->createTasteDescriptor('Own B ' . $i)->id);
        }

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);
        $repeatRankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$candidateB->id, $candidateA->id], $rankedIds->all());
        $this->assertSame($rankedIds->all(), $repeatRankedIds->all());
    }

    public function test_get_similar_ingredients_substitution_linked_candidate_outranks_otherwise_equal_one(): void
    {
        $membership = $this->setupBarMembership();

        $parent = Ingredient::factory()->for($membership->bar)->create(['name' => 'Parent']);
        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'parent_ingredient_id' => $parent->id, 'distillery' => 'Shared Distillery', 'origin' => 'Shared Origin', 'strength' => 40.0]);
        $linked = Ingredient::factory()->for($membership->bar)->create(['name' => 'Linked', 'parent_ingredient_id' => $parent->id, 'distillery' => 'Shared Distillery', 'origin' => 'Shared Origin', 'strength' => 40.0]);
        $unlinked = Ingredient::factory()->for($membership->bar)->create(['name' => 'Unlinked', 'parent_ingredient_id' => $parent->id, 'distillery' => 'Shared Distillery', 'origin' => 'Shared Origin', 'strength' => 40.0]);

        $descriptor = $this->createTasteDescriptor('Floral');
        foreach ([$reference, $linked, $unlinked] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $cocktail = Cocktail::factory()->for($membership->bar)->create(['name' => 'Recipe']);
        $cocktailIngredient = CocktailIngredient::factory()->for($cocktail, 'cocktail')->for($reference, 'ingredient')->create(['optional' => false]);
        CocktailIngredientSubstitute::factory()->for($cocktailIngredient, 'cocktailIngredient')->for($linked, 'ingredient')->create();

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$linked->id, $unlinked->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_same_distillery_outranks_different_distillery(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => 'Shared Distillery', 'strength' => 40.0]);
        $sameDistillery = Ingredient::factory()->for($membership->bar)->create(['name' => 'Same Distillery', 'origin' => null, 'distillery' => 'Shared Distillery', 'strength' => 40.0]);
        $otherDistillery = Ingredient::factory()->for($membership->bar)->create(['name' => 'Other Distillery', 'origin' => null, 'distillery' => 'Other Distillery', 'strength' => 40.0]);

        $descriptor = $this->createTasteDescriptor('Floral');
        foreach ([$reference, $sameDistillery, $otherDistillery] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$sameDistillery->id, $otherDistillery->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_same_parent_outranks_different_parent(): void
    {
        $membership = $this->setupBarMembership();

        $referenceParent = Ingredient::factory()->for($membership->bar)->create(['name' => 'Ref Parent']);
        $otherParent = Ingredient::factory()->for($membership->bar)->create(['name' => 'Other Parent']);
        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'parent_ingredient_id' => $referenceParent->id, 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $sameParent = Ingredient::factory()->for($membership->bar)->create(['name' => 'Same Parent', 'parent_ingredient_id' => $referenceParent->id, 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $otherParentChild = Ingredient::factory()->for($membership->bar)->create(['name' => 'Other Parent Child', 'parent_ingredient_id' => $otherParent->id, 'origin' => null, 'distillery' => null, 'strength' => 40.0]);

        $descriptor = $this->createTasteDescriptor('Floral');
        foreach ([$reference, $sameParent, $otherParentChild] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$sameParent->id, $otherParentChild->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_same_origin_outranks_different_origin(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => 'Scotland', 'distillery' => null, 'strength' => 40.0]);
        $sameOrigin = Ingredient::factory()->for($membership->bar)->create(['name' => 'Same Origin', 'origin' => 'Scotland', 'distillery' => null, 'strength' => 40.0]);
        $otherOrigin = Ingredient::factory()->for($membership->bar)->create(['name' => 'Other Origin', 'origin' => 'Japan', 'distillery' => null, 'strength' => 40.0]);

        $descriptor = $this->createTasteDescriptor('Floral');
        foreach ([$reference, $sameOrigin, $otherOrigin] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$sameOrigin->id, $otherOrigin->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_closer_strength_outranks_distant_strength(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $closerStrength = Ingredient::factory()->for($membership->bar)->create(['name' => 'Closer Strength', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $distantStrength = Ingredient::factory()->for($membership->bar)->create(['name' => 'Distant Strength', 'origin' => null, 'distillery' => null, 'strength' => 80.0]);

        $descriptor = $this->createTasteDescriptor('Floral');
        foreach ([$reference, $closerStrength, $distantStrength] as $ingredient) {
            $ingredient->tasteDescriptors()->attach($descriptor->id);
        }

        $service = resolve(IngredientService::class);
        $rankedIds = $service->getSimilarIngredients($reference);

        $this->assertSame([$closerStrength->id, $distantStrength->id], $rankedIds->all());
    }

    public function test_get_similar_ingredients_returns_empty_collection_for_degenerate_reference(): void
    {
        $membership = $this->setupBarMembership();

        Ingredient::factory()->for($membership->bar)->create(['name' => 'Something Else', 'origin' => null, 'distillery' => null]);
        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => null]);

        $service = resolve(IngredientService::class);

        $this->assertCount(0, $service->getSimilarIngredients($reference));
    }

    public function test_get_similar_ingredients_limit_controls_result_count(): void
    {
        $membership = $this->setupBarMembership();

        $reference = Ingredient::factory()->for($membership->bar)->create(['name' => 'Reference', 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
        $floral = $this->createTasteDescriptor('Floral');
        $reference->tasteDescriptors()->attach($floral->id);

        $candidateNames = [];
        for ($i = 1; $i <= 6; $i++) {
            $name = 'Candidate ' . $i;
            $candidateNames[] = $name;
            $ingredient = Ingredient::factory()->for($membership->bar)->create(['name' => $name, 'origin' => null, 'distillery' => null, 'strength' => 40.0]);
            $ingredient->tasteDescriptors()->attach($floral->id);
        }

        $service = resolve(IngredientService::class);

        // Top 3 by name among equal scores
        $limitedIds = $service->getSimilarIngredients($reference, 3);
        $this->assertCount(3, $limitedIds);
        $this->assertSame(
            Ingredient::whereIn('name', array_slice($candidateNames, 0, 3))->pluck('id')->all(),
            $limitedIds->all(),
        );

        // Default limit of 5
        $this->assertCount(5, $service->getSimilarIngredients($reference));

        // Fewer candidates than the requested limit returns all of them
        $this->assertCount(6, $service->getSimilarIngredients($reference, 100));
    }

    private function createTasteDescriptor(string $name): TasteDescriptor
    {
        // Some descriptors are seeded by migrations, so reuse them when present
        $existing = TasteDescriptor::where('normalized_name', mb_strtolower($name))->first();
        if ($existing !== null) {
            return $existing;
        }

        return TasteDescriptor::factory()->create(['name' => $name, 'normalized_name' => mb_strtolower($name)]);
    }
}
