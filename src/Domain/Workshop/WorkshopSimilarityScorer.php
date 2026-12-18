<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

/**
 * Hierarchy-aware similarity scoring between a workshop draft and the
 * cocktails of a bar. Pure and deterministic.
 *
 * Ingredient matching weights (per draft ingredient):
 *  - exact ingredient: 1.0
 *  - ancestor or descendant in the ingredient taxonomy: 0.75
 *  - known substitute (either direction): 0.70
 *  - sibling sharing the same parent ingredient: 0.40
 */
final class WorkshopSimilarityScorer
{
    public const float WEIGHT_EXACT = 1.0;
    public const float WEIGHT_HIERARCHY = 0.75;
    public const float WEIGHT_SUBSTITUTE = 0.70;
    public const float WEIGHT_SIBLING = 0.40;

    /** Bonus added to the normalized score when the base ingredient (sort = 1) matches exactly. */
    public const float BASE_INGREDIENT_BONUS = 0.15;

    /**
     * @param WorkshopIngredient[] $draftIngredients
     * @param WorkshopCandidateCocktail[] $candidates
     * @param array<int, int|null> $parentIds Ingredient ID => parent ingredient ID
     * @param array<int, list<int>> $substituteMap Ingredient ID => substitute ingredient IDs
     *
     * @return SimilarCocktailMatch[] Sorted by score desc, name asc (case-insensitive)
     */
    public static function score(
        array $draftIngredients,
        array $candidates,
        array $parentIds,
        array $substituteMap,
        int $limit = 10,
    ): array {
        $draftIngredients = self::filterFilledDraftIngredients($draftIngredients);
        if (count($draftIngredients) === 0) {
            return [];
        }

        $matches = [];
        foreach ($candidates as $candidate) {
            $match = self::scoreCandidate($draftIngredients, $candidate, $parentIds, $substituteMap);
            if ($match !== null && $match->score > 0.0) {
                $matches[] = $match;
            }
        }

        usort($matches, self::getSortCallback());

        return array_slice($matches, 0, $limit);
    }

    /**
     * @param WorkshopIngredient[] $draftIngredients
     * @param WorkshopCandidateCocktail[] $candidates
     * @param array<int, int|null> $parentIds
     * @param array<int, list<int>> $substituteMap
     *
     * @return array{matches: SimilarCocktailMatch[], matchWeights: array<int, float>}
     */
    public static function scoreWithWeights(
        array $draftIngredients,
        array $candidates,
        array $parentIds,
        array $substituteMap,
        int $limit = 10,
    ): array {
        $draftIngredients = self::filterFilledDraftIngredients($draftIngredients);
        if (count($draftIngredients) === 0) {
            return ['matches' => [], 'matchWeights' => []];
        }

        $matches = [];
        $matchWeights = [];
        foreach ($candidates as $candidate) {
            $result = self::scoreCandidateWithWeight($draftIngredients, $candidate, $parentIds, $substituteMap);
            if ($result === null) {
                continue;
            }

            [$match, $weight] = $result;
            if ($weight <= 0.0) {
                continue;
            }

            $matches[] = $match;
            $matchWeights[$candidate->cocktailId->value] = $weight;
        }

        usort($matches, self::getSortCallback());

        return ['matches' => array_slice($matches, 0, $limit), 'matchWeights' => $matchWeights];
    }

    /**
     * @param WorkshopIngredient[] $draftIngredients
     *
     * @return WorkshopIngredient[]
     */
    public static function filterFilledDraftIngredients(array $draftIngredients): array
    {
        return array_values(array_filter(
            $draftIngredients,
            fn (WorkshopIngredient $ingredient) => $ingredient->ingredientId !== null,
        ));
    }

    /**
     * @param WorkshopIngredient[] $draftIngredients
     * @param array<int, int|null> $parentIds
     * @param array<int, list<int>> $substituteMap
     */
    private static function scoreCandidate(
        array $draftIngredients,
        WorkshopCandidateCocktail $candidate,
        array $parentIds,
        array $substituteMap,
    ): ?SimilarCocktailMatch {
        $result = self::scoreCandidateWithWeight($draftIngredients, $candidate, $parentIds, $substituteMap);

        return $result === null ? null : $result[0];
    }

    /**
     * @param WorkshopIngredient[] $draftIngredients
     * @param array<int, int|null> $parentIds
     * @param array<int, list<int>> $substituteMap
     *
     * @return array{0: SimilarCocktailMatch, 1: float}|null
     */
    private static function scoreCandidateWithWeight(
        array $draftIngredients,
        WorkshopCandidateCocktail $candidate,
        array $parentIds,
        array $substituteMap,
    ): ?array {
        $candidateIngredients = $candidate->ingredients;
        if (count($candidateIngredients) === 0) {
            return null;
        }

        $requiredIngredients = array_values(array_filter(
            $candidateIngredients,
            fn (WorkshopCandidateIngredient $ingredient) => !$ingredient->isOptional,
        ));

        $requiredCount = max(count($requiredIngredients), 1);
        $draftCount = count($draftIngredients);

        $weightedOverlap = 0.0;
        $sharedIngredientIds = [];
        $missingFromDraft = [];
        $matchedDraftIds = [];
        $baseIngredientMatches = false;

        foreach ($candidateIngredients as $candidateIngredient) {
            $bestWeight = 0.0;
            $bestDraftId = null;

            foreach ($draftIngredients as $draftIngredient) {
                $draftId = (int) $draftIngredient->ingredientId?->value;
                $weight = self::getMatchWeight($draftId, $candidateIngredient->ingredientId, $parentIds, $substituteMap);
                if ($weight > $bestWeight) {
                    $bestWeight = $weight;
                    $bestDraftId = $draftId;
                }
            }

            if ($bestWeight <= 0.0) {
                if (!$candidateIngredient->isOptional) {
                    $missingFromDraft[] = $candidateIngredient->ingredientId;
                }

                continue;
            }

            // Only required ingredients contribute to the weighted overlap
            if (!$candidateIngredient->isOptional) {
                $weightedOverlap += $bestWeight;
                $sharedIngredientIds[] = $candidateIngredient->ingredientId;
            }

            $matchedDraftIds[$bestDraftId] = true;

            if ($candidateIngredient->sort === 1 && $bestWeight >= self::WEIGHT_EXACT) {
                $baseIngredientMatches = true;
            }
        }

        $extraInDraft = [];
        foreach ($draftIngredients as $draftIngredient) {
            $draftId = (int) $draftIngredient->ingredientId?->value;
            if (!isset($matchedDraftIds[$draftId])) {
                $extraInDraft[] = $draftId;
            }
        }

        $score = (2.0 * $weightedOverlap) / ($draftCount + $requiredCount);
        if ($baseIngredientMatches) {
            $score += self::BASE_INGREDIENT_BONUS;
        }

        $match = new SimilarCocktailMatch(
            cocktailId: $candidate->cocktailId->value,
            name: $candidate->name->toString(),
            score: round(min($score, 1.0 + self::BASE_INGREDIENT_BONUS), 4),
            sharedIngredientIds: $sharedIngredientIds,
            missingFromDraft: $missingFromDraft,
            extraInDraft: $extraInDraft,
        );

        return [$match, $score];
    }

    /**
     * @param array<int, int|null> $parentIds
     * @param array<int, list<int>> $substituteMap
     */
    public static function getMatchWeight(int $draftIngredientId, int $candidateIngredientId, array $parentIds, array $substituteMap): float
    {
        if ($draftIngredientId === $candidateIngredientId) {
            return self::WEIGHT_EXACT;
        }

        if (self::isAncestor($parentIds, $draftIngredientId, $candidateIngredientId)
            || self::isAncestor($parentIds, $candidateIngredientId, $draftIngredientId)) {
            return self::WEIGHT_HIERARCHY;
        }

        if (in_array($candidateIngredientId, $substituteMap[$draftIngredientId] ?? [], true)
            || in_array($draftIngredientId, $substituteMap[$candidateIngredientId] ?? [], true)) {
            return self::WEIGHT_SUBSTITUTE;
        }

        if (($parentIds[$draftIngredientId] ?? null) !== null
            && $parentIds[$draftIngredientId] === ($parentIds[$candidateIngredientId] ?? null)) {
            return self::WEIGHT_SIBLING;
        }

        return 0.0;
    }

    /**
     * @param array<int, int|null> $parentIds
     */
    private static function isAncestor(array $parentIds, int $ingredientId, int $possibleAncestorId): bool
    {
        $current = $parentIds[$ingredientId] ?? null;
        $guard = 0;

        while ($current !== null && $guard < 20) {
            if ($current === $possibleAncestorId) {
                return true;
            }

            $current = $parentIds[$current] ?? null;
            $guard++;
        }

        return false;
    }

    /**
     * @return callable(SimilarCocktailMatch, SimilarCocktailMatch): int
     */
    private static function getSortCallback(): callable
    {
        return static fn (SimilarCocktailMatch $a, SimilarCocktailMatch $b) => $b->score <=> $a->score
            ?: strcasecmp($a->name, $b->name)
            ?: $a->cocktailId <=> $b->cocktailId;
    }
}
