<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Workshop;

use PHPUnit\Framework\TestCase;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Workshop\WorkshopCandidateCocktail;
use BarAssistant\Domain\Workshop\WorkshopCandidateIngredient;
use BarAssistant\Domain\Workshop\WorkshopSimilarityScorer as Scorer;

final class WorkshopSimilarityScorerTest extends TestCase
{
    /**
     * Taxonomy used across the tests:
     *  10 Rye Whiskey (root)
     *  11 Rittenhouse Rye (child of 10)
     *  12 Bourbon (child of 10)
     *  20 Sweet Vermouth (root, substitute of 10)
     *  30 Orange Liqueur (root)
     */
    private function getParentIds(): array
    {
        return [
            10 => null,
            11 => 10,
            12 => 10,
            20 => null,
            30 => null,
            40 => null,
        ];
    }

    private function getSubstituteMap(): array
    {
        return [
            10 => [20],
            20 => [10],
        ];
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
                    sort: $ingredient[1],
                    isOptional: $ingredient[2] ?? false,
                    amountWithUnits: AmountWithUnits::from(30.0, Unit::from('ml')),
                ),
                $ingredients,
            ),
        );
    }

    public function test_exact_ingredient_matches_with_full_weight(): void
    {
        $weight = Scorer::getMatchWeight(10, 10, $this->getParentIds(), $this->getSubstituteMap());

        $this->assertSame(Scorer::WEIGHT_EXACT, $weight);
    }

    public function test_ancestor_and_descendant_match_with_hierarchy_weight(): void
    {
        $parentIds = $this->getParentIds();

        $this->assertSame(Scorer::WEIGHT_HIERARCHY, Scorer::getMatchWeight(11, 10, $parentIds, $this->getSubstituteMap()));
        $this->assertSame(Scorer::WEIGHT_HIERARCHY, Scorer::getMatchWeight(10, 11, $parentIds, $this->getSubstituteMap()));
    }

    public function test_substitute_matches_in_both_directions(): void
    {
        $this->assertSame(Scorer::WEIGHT_SUBSTITUTE, Scorer::getMatchWeight(10, 20, $this->getParentIds(), $this->getSubstituteMap()));
        $this->assertSame(Scorer::WEIGHT_SUBSTITUTE, Scorer::getMatchWeight(20, 10, $this->getParentIds(), $this->getSubstituteMap()));
    }

    public function test_same_parent_siblings_match_with_sibling_weight(): void
    {
        $this->assertSame(Scorer::WEIGHT_SIBLING, Scorer::getMatchWeight(11, 12, $this->getParentIds(), $this->getSubstituteMap()));
    }

    public function test_unrelated_ingredients_do_not_match(): void
    {
        $this->assertSame(0.0, Scorer::getMatchWeight(11, 30, $this->getParentIds(), $this->getSubstituteMap()));
        $this->assertSame(0.0, Scorer::getMatchWeight(30, 40, $this->getParentIds(), $this->getSubstituteMap()));
    }

    public function test_scores_candidate_with_normalized_overlap_and_base_bonus(): void
    {
        // Draft: [10, 30]; candidate: [10 (base), 30, 40]
        // Overlap = 2.0 -> 2 * 2 / (2 + 3) = 0.8 + 0.15 base bonus = 0.95
        $matches = Scorer::score(
            [$this->makeDraftIngredient(10), $this->makeDraftIngredient(30, 2)],
            [$this->makeCandidate(1, 'Test Cocktail', [[10, 1], [30, 2], [40, 3]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertCount(1, $matches);
        $this->assertSame(0.95, $matches[0]->score);
        $this->assertEqualsCanonicalizing([10, 30], $matches[0]->sharedIngredientIds);
        $this->assertEqualsCanonicalizing([40], $matches[0]->missingFromDraft);
        $this->assertSame([], $matches[0]->extraInDraft);
    }

    public function test_hierarchy_matches_contribute_to_overlap_and_diff(): void
    {
        // Draft base 11 (Rittenhouse Rye) matches candidate base 10 (Rye Whiskey) at 0.75
        // Overlap = 0.75 -> 2 * 0.75 / (1 + 1) = 0.75 (no bonus, not exact)
        $matches = Scorer::score(
            [$this->makeDraftIngredient(11)],
            [$this->makeCandidate(1, 'Rye Cocktail', [[10, 1]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertCount(1, $matches);
        $this->assertSame(0.75, $matches[0]->score);
        $this->assertEqualsCanonicalizing([10], $matches[0]->sharedIngredientIds);
        $this->assertSame([], $matches[0]->extraInDraft);
    }

    public function test_optional_candidate_ingredients_do_not_contribute_to_overlap(): void
    {
        // Draft: [10]; candidate: [10 (base)] + optional [40]
        // Overlap = 1.0 -> 2 * 1 / (1 + 1) = 1.0 + 0.15 bonus = 1.15
        $matches = Scorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Test Cocktail', [[10, 1], [40, 2, true]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertCount(1, $matches);
        $this->assertSame(1.15, $matches[0]->score);
        $this->assertEqualsCanonicalizing([10], $matches[0]->sharedIngredientIds);
        $this->assertSame([], $matches[0]->missingFromDraft);
    }

    public function test_unfilled_draft_slots_are_ignored(): void
    {
        $matches = Scorer::score(
            [
                WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(30.0, Unit::from('ml')), sortIndex: 1),
                $this->makeDraftIngredient(10, 2),
            ],
            [$this->makeCandidate(1, 'Test Cocktail', [[10, 1]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        // Draft count is 1 (only the filled slot counts)
        // Overlap = 1.0 -> 2 * 1 / (1 + 1) = 1.0 + 0.15 bonus = 1.15
        $this->assertCount(1, $matches);
        $this->assertSame(1.15, $matches[0]->score);
    }

    public function test_candidates_without_any_overlap_are_not_returned(): void
    {
        $matches = Scorer::score(
            [$this->makeDraftIngredient(10)],
            [$this->makeCandidate(1, 'Unrelated', [[30, 1]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertSame([], $matches);
    }

    public function test_empty_draft_returns_no_matches(): void
    {
        $matches = Scorer::score(
            [WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(30.0, Unit::from('ml')), sortIndex: 1)],
            [$this->makeCandidate(1, 'Test Cocktail', [[10, 1]])],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertSame([], $matches);
    }

    public function test_matches_are_sorted_by_score_then_case_insensitive_name(): void
    {
        $candidates = [
            $this->makeCandidate(1, 'bravo', [[10, 1]]),   // 1.15
            $this->makeCandidate(2, 'Alpha', [[10, 1]]),   // 1.15, name sorts first
            $this->makeCandidate(3, 'Charlie', [[10, 2]]), // lower score, no base bonus
        ];

        $matches = Scorer::score(
            [$this->makeDraftIngredient(10)],
            $candidates,
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        $this->assertSame(['Alpha', 'bravo', 'Charlie'], array_map(fn ($m) => $m->name, $matches));
    }

    public function test_limit_truncates_results(): void
    {
        $candidates = [
            $this->makeCandidate(1, 'One', [[10, 1], [30, 2]]),
            $this->makeCandidate(2, 'Two', [[10, 1], [40, 2]]),
            $this->makeCandidate(3, 'Three', [[10, 1]]),
        ];

        $matches = Scorer::score(
            [$this->makeDraftIngredient(10)],
            $candidates,
            $this->getParentIds(),
            $this->getSubstituteMap(),
            limit: 2,
        );

        // Three (1.15) beats One/Two (0.8167); One wins the name tie-break
        $this->assertCount(2, $matches);
        $this->assertSame('Three', $matches[0]->name);
        $this->assertSame('One', $matches[1]->name);
    }

    public function test_score_with_weights_returns_raw_weights_per_candidate(): void
    {
        $result = Scorer::scoreWithWeights(
            [$this->makeDraftIngredient(10)],
            [
                $this->makeCandidate(1, 'One', [[10, 1], [30, 2]]),
                $this->makeCandidate(2, 'Unrelated', [[30, 1]]),
            ],
            $this->getParentIds(),
            $this->getSubstituteMap(),
        );

        // Draft 1 vs required 2: 2 * 1 / 3 = 0.6667 + 0.15 bonus
        $this->assertCount(1, $result['matches']);
        $this->assertEqualsWithDelta(0.6667 + Scorer::BASE_INGREDIENT_BONUS, $result['matchWeights'][1], 0.0001);
        $this->assertArrayNotHasKey(2, $result['matchWeights']);
    }
}
