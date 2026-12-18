<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Workshop;

use PHPUnit\Framework\TestCase;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Workshop\WorkshopIngredientInfo;
use BarAssistant\Domain\Workshop\WorkshopSuggestionScorer;
use BarAssistant\Domain\Workshop\WorkshopCandidateCocktail;
use BarAssistant\Domain\Workshop\WorkshopCandidateIngredient;

final class WorkshopSuggestionScorerTest extends TestCase
{
    /**
     * Taxonomy used across the tests:
     *  1 "Spirits" (root)
     *  10 Rye Whiskey (child of 1)
     *  11 Rittenhouse Rye (child of 10)
     *  3 "Juices" (root)
     *  30 Lemon Juice (child of 3)
     *  40 Sugar Syrup (root)
     *  50 Angostura Bitters (root)
     */
    private function getParentIds(): array
    {
        return [
            1 => null,
            10 => 1,
            11 => 10,
            3 => null,
            30 => 3,
            40 => null,
            50 => null,
        ];
    }

    private function getIngredientInfos(): array
    {
        $infos = [];
        foreach ($this->getParentIds() as $id => $parentId) {
            $names = [
                1 => 'Spirits',
                10 => 'Rye Whiskey',
                11 => 'Rittenhouse Rye',
                3 => 'Juices',
                30 => 'Lemon Juice',
                40 => 'Sugar Syrup',
                50 => 'Angostura Bitters',
            ];

            $infos[$id] = new WorkshopIngredientInfo(
                ingredientId: $id,
                name: $names[$id],
                color: null,
                parentIngredientId: $parentId,
                abv: ABV::from($id === 10 || $id === 11 ? 50.0 : 0.0),
                tasteDescriptors: [],
            );
        }

        return $infos;
    }

    private function makeDraftIngredient(int $ingredientId, int $sort = 1): WorkshopIngredient
    {
        return WorkshopIngredient::create(
            ingredientId: new IngredientId($ingredientId),
            amountWithUnits: AmountWithUnits::from(45.0, Unit::from('ml')),
            sortIndex: $sort,
        );
    }

    private function makeCandidate(int $cocktailId, string $name, array $ingredients): WorkshopCandidateCocktail
    {
        return new WorkshopCandidateCocktail(
            cocktailId: new CocktailId($cocktailId),
            name: Name::fromString($name),
            ingredients: array_map(
                fn (array $ingredient) => new WorkshopCandidateIngredient(
                    ingredientId: $ingredient[0],
                    name: 'Ingredient ' . $ingredient[0],
                    sort: $ingredient[1] ?? 1,
                    isOptional: $ingredient[2] ?? false,
                    amountWithUnits: AmountWithUnits::from($ingredient[3] ?? 30.0, Unit::from($ingredient[4] ?? 'ml')),
                ),
                $ingredients,
            ),
        );
    }

    public function test_suggests_co_occurring_ingredients_weighted_by_squared_match(): void
    {
        // Draft: [10]; candidate A: [10, 30] -> match 2*1/(1+2) + 0.15 bonus = 0.8167, weight² = 0.667
        // Candidate B: [10, 30, 40] -> match 2*1/(1+3) + 0.15 bonus = 0.65, weight² = 0.4225
        // 30 accumulates 0.667 + 0.4225 = 1.0894; 40 accumulates 0.4225
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [
                $this->makeCandidate(1, 'Whiskey Sour', [[10, 1], [30, 2]]),
                $this->makeCandidate(2, 'Old Fashioned', [[10, 1], [30, 2], [40, 3]]),
            ],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
            [],
        );

        $this->assertCount(2, $suggestions);
        $this->assertSame(30, $suggestions[0]->ingredientId);
        $this->assertEqualsWithDelta(1.0894, $suggestions[0]->score, 0.0001);
        $this->assertEqualsWithDelta(0.4225, $suggestions[1]->score, 0.0001);
    }

    public function test_excludes_draft_ingredients_and_their_ancestors_and_descendants(): void
    {
        // Candidate contains the draft ingredient (10), its ancestor (1)
        // and its descendant (11) — none of those may be suggested
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Test', [[10, 1], [1, 2], [11, 3], [30, 4]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame(30, $suggestions[0]->ingredientId);
    }

    public function test_optional_candidate_ingredients_are_not_suggested(): void
    {
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Test', [[10, 1], [30, 2], [40, 3, true]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame(30, $suggestions[0]->ingredientId);
    }

    public function test_typical_amount_is_median_of_convertible_volumes(): void
    {
        // Samples: 30 ml, 20 oz (= 591.47 ml? no: 20 oz), 45 ml -> median of [30, 591.4, 45]
        // Use realistic samples instead: 30 ml, 45 ml, 15 ml -> median 30 ml
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [
                $this->makeCandidate(1, 'A', [[10, 1], [30, 2, false, 30.0, 'ml']]),
                $this->makeCandidate(2, 'B', [[10, 1], [30, 2, false, 45.0, 'ml']]),
                $this->makeCandidate(3, 'C', [[10, 1], [30, 2, false, 15.0, 'ml']]),
            ],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame(30.0, $suggestions[0]->typicalAmountWithUnits?->amountMin);
        $this->assertSame('ml', $suggestions[0]->typicalAmountWithUnits?->units->value);
    }

    public function test_typical_amount_converts_non_ml_units_to_ml(): void
    {
        // The unit converter approximates 1 oz as 30 ml
        // Samples: 1 oz (30 ml), 2 oz (60 ml), 1 oz (30 ml) -> median 30 ml
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [
                $this->makeCandidate(1, 'A', [[10, 1], [30, 2, false, 1.0, 'oz']]),
                $this->makeCandidate(2, 'B', [[10, 1], [30, 2, false, 2.0, 'oz']]),
                $this->makeCandidate(3, 'C', [[10, 1], [30, 2, false, 1.0, 'oz']]),
            ],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame('ml', $suggestions[0]->typicalAmountWithUnits?->units->value);
        $this->assertSame(30.0, $suggestions[0]->typicalAmountWithUnits?->amountMin);
    }

    public function test_typical_amount_falls_back_to_mode_unit_for_non_convertible_units(): void
    {
        // "drop" is not a convertible unit: mode unit 'drop', median 2.5
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [
                $this->makeCandidate(1, 'A', [[10, 1], [50, 2, false, 2.0, 'drop']]),
                $this->makeCandidate(2, 'B', [[10, 1], [50, 2, false, 3.0, 'drop']]),
                $this->makeCandidate(3, 'C', [[10, 1], [50, 2, false, 1.0, 'ml']]),
            ],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame('drop', $suggestions[0]->typicalAmountWithUnits?->units->value);
        $this->assertSame(2.5, $suggestions[0]->typicalAmountWithUnits?->amountMin);
    }

    public function test_only_bar_shelf_filters_unstocked_suggestions(): void
    {
        $candidates = [
            $this->makeCandidate(1, 'A', [[10, 1], [30, 2]]),
            $this->makeCandidate(2, 'B', [[10, 1], [40, 2]]),
        ];

        $all = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            $candidates,
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
            shelfIngredientIds: [30],
            onlyBarShelf: true,
        );

        $this->assertCount(1, $all);
        $this->assertSame(30, $all[0]->ingredientId);
        $this->assertTrue($all[0]->inBarShelf);
    }

    public function test_ancestor_of_stocked_ingredient_counts_as_in_shelf(): void
    {
        // Ingredient 1 ("Spirits") is not stocked directly, but its
        // descendant 10 is — so 1 counts as covered
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(30)],
            [$this->makeCandidate(1, 'Test', [[30, 1], [1, 2]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
            shelfIngredientIds: [10],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame(1, $suggestions[0]->ingredientId);
        $this->assertTrue($suggestions[0]->inBarShelf);
    }

    public function test_attaches_root_category_metadata(): void
    {
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Test', [[10, 1], [30, 2]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertCount(1, $suggestions);
        $this->assertSame(3, $suggestions[0]->rootCategoryId);
        $this->assertSame('Juices', $suggestions[0]->rootCategoryName);
    }

    public function test_empty_draft_returns_no_suggestions(): void
    {
        $suggestions = WorkshopSuggestionScorer::score(
            [WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(30.0, Unit::from('ml')), sortIndex: 1)],
            [$this->makeCandidate(1, 'Test', [[10, 1], [30, 2]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertSame([], $suggestions);
    }

    public function test_candidates_without_match_contribute_nothing(): void
    {
        $suggestions = WorkshopSuggestionScorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Unrelated', [[30, 1], [40, 2]])],
            $this->getIngredientInfos(),
            $this->getParentIds(),
            [],
        );

        $this->assertSame([], $suggestions);
    }
}
