<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Common\AmountWithUnits;

/**
 * Co-occurrence based ingredient suggestions. For every candidate
 * cocktail that matches the draft, its remaining ingredients get a
 * score contribution weighted by the squared match weight, so
 * multi-ingredient matches strongly outrank single-ingredient ones.
 *
 * Pure and deterministic.
 */
final class WorkshopSuggestionScorer
{
    /**
     * @param WorkshopIngredient[] $draftIngredients
     * @param WorkshopCandidateCocktail[] $candidates
     * @param array<int, WorkshopIngredientInfo> $ingredientInfo Ingredient ID => info
     * @param array<int, int|null> $parentIds Ingredient ID => parent ingredient ID
     * @param array<int, list<int>> $substituteMap Ingredient ID => substitute ingredient IDs
     * @param list<int> $shelfIngredientIds Ingredient IDs stocked in the bar shelf
     *
     * @return SuggestedIngredient[] Sorted by score desc, name asc (case-insensitive)
     */
    public static function score(
        array $draftIngredients,
        array $candidates,
        array $ingredientInfo,
        array $parentIds,
        array $substituteMap,
        array $shelfIngredientIds = [],
        bool $onlyBarShelf = false,
        int $limit = 20,
    ): array {
        $draftIngredients = WorkshopSimilarityScorer::filterFilledDraftIngredients($draftIngredients);
        if (count($draftIngredients) === 0) {
            return [];
        }

        $excludedIds = self::getExcludedIngredientIds($draftIngredients, $parentIds);
        $inShelfIds = self::getEffectiveShelfIngredientIds($shelfIngredientIds, $parentIds);

        $scores = [];
        $amountSamples = [];

        $result = WorkshopSimilarityScorer::scoreWithWeights(
            $draftIngredients,
            $candidates,
            $parentIds,
            $substituteMap,
            limit: count($candidates),
        );
        $matchWeights = $result['matchWeights'];

        foreach ($candidates as $candidate) {
            $matchWeight = $matchWeights[$candidate->cocktailId->value] ?? 0.0;
            if ($matchWeight <= 0.0) {
                continue;
            }

            $cocktailWeight = $matchWeight ** 2;

            foreach ($candidate->ingredients as $candidateIngredient) {
                $ingredientId = $candidateIngredient->ingredientId;
                if ($candidateIngredient->isOptional || isset($excludedIds[$ingredientId])) {
                    continue;
                }

                if (!isset($ingredientInfo[$ingredientId])) {
                    continue;
                }

                $scores[$ingredientId] = ($scores[$ingredientId] ?? 0.0) + $cocktailWeight;

                if ($candidateIngredient->amountWithUnits !== null) {
                    $amountSamples[$ingredientId][] = $candidateIngredient->amountWithUnits;
                }
            }
        }

        $suggestions = [];
        foreach ($scores as $ingredientId => $score) {
            $info = $ingredientInfo[$ingredientId];
            $inBarShelf = isset($inShelfIds[$ingredientId]);

            if ($onlyBarShelf && !$inBarShelf) {
                continue;
            }

            $typicalAmountWithUnits = self::getTypicalAmount($amountSamples[$ingredientId] ?? []);

            $rootCategory = self::getRootCategory($ingredientId, $ingredientInfo, $parentIds);

            $suggestions[] = new SuggestedIngredient(
                ingredientId: $ingredientId,
                name: $info->name,
                score: round($score, 4),
                typicalAmountWithUnits: $typicalAmountWithUnits,
                rootCategoryId: $rootCategory[0],
                rootCategoryName: $rootCategory[1],
                inBarShelf: $inBarShelf,
            );
        }

        usort($suggestions, static fn (SuggestedIngredient $a, SuggestedIngredient $b) => $b->score <=> $a->score
            ?: strcasecmp($a->name, $b->name)
            ?: $a->ingredientId <=> $b->ingredientId);

        return array_slice($suggestions, 0, $limit);
    }

    /**
     * Draft ingredient IDs plus all their ancestors and descendants.
     *
     * @param WorkshopIngredient[] $draftIngredients
     * @param array<int, int|null> $parentIds
     *
     * @return array<int, true>
     */
    private static function getExcludedIngredientIds(array $draftIngredients, array $parentIds): array
    {
        $excluded = [];
        $childrenMap = [];
        foreach ($parentIds as $ingredientId => $parentId) {
            if ($parentId !== null) {
                $childrenMap[$parentId][] = $ingredientId;
            }
        }

        $markAncestors = static function (int $ingredientId) use (&$excluded, $parentIds): void {
            $excluded[$ingredientId] = true;
            $current = $parentIds[$ingredientId] ?? null;
            $guard = 0;
            while ($current !== null && $guard < 20) {
                $excluded[$current] = true;
                $current = $parentIds[$current] ?? null;
                $guard++;
            }
        };

        foreach ($draftIngredients as $draftIngredient) {
            $ingredientId = (int) $draftIngredient->ingredientId?->value;
            $markAncestors($ingredientId);

            $queue = [$ingredientId];
            $guard = 0;
            while ($queue !== [] && $guard < 500) {
                $current = array_shift($queue);
                foreach ($childrenMap[$current] ?? [] as $childId) {
                    if (!isset($excluded[$childId])) {
                        $excluded[$childId] = true;
                        $queue[] = $childId;
                    }

                    $guard++;
                }
            }
        }

        return $excluded;
    }

    /**
     * The bar shelf plus every ancestor of a stocked ingredient
     * (a generic ingredient is "covered" when one of its variants is
     * stocked).
     *
     * @param list<int> $shelfIngredientIds
     * @param array<int, int|null> $parentIds
     *
     * @return array<int, true>
     */
    private static function getEffectiveShelfIngredientIds(array $shelfIngredientIds, array $parentIds): array
    {
        $effective = [];
        foreach ($shelfIngredientIds as $ingredientId) {
            $current = $ingredientId;
            $guard = 0;
            while ($current !== null && !isset($effective[$current]) && $guard < 20) {
                $effective[$current] = true;
                $current = $parentIds[$current] ?? null;
                $guard++;
            }
        }

        return $effective;
    }

    /**
     * Median converted volume in ml when all samples are convertible,
     * otherwise the most frequent unit with the median raw amount.
     *
     * @param list<AmountWithUnits> $samples
     */
    private static function getTypicalAmount(array $samples): ?AmountWithUnits
    {
        if (count($samples) === 0) {
            return null;
        }

        $volumesMl = [];
        foreach ($samples as $sample) {
            $volumeMl = self::convertToMl($sample);
            if ($volumeMl === null) {
                $volumesMl = [];
                break;
            }

            $volumesMl[] = $volumeMl->toMl();
        }

        if (count($volumesMl) > 0) {
            return AmountWithUnits::from(round(self::getMedian($volumesMl), 2), Unit::from('ml'));
        }

        $unitCounts = [];
        foreach ($samples as $sample) {
            $units = $sample->units->value;
            $unitCounts[$units] = ($unitCounts[$units] ?? 0) + 1;
        }

        uasort($unitCounts, static fn (int $a, int $b) => $b <=> $a);
        $modeUnit = (string) array_key_first($unitCounts);

        $modeUnitAmounts = [];
        foreach ($samples as $sample) {
            if ($sample->units->value === $modeUnit) {
                $modeUnitAmounts[] = $sample->amountMin;
            }
        }

        return AmountWithUnits::from(round(self::getMedian($modeUnitAmounts), 2), Unit::from($modeUnit));
    }

    private static function convertToMl(AmountWithUnits $amountWithUnits): ?Volume
    {
        $unit = $amountWithUnits->units;
        if ($unit->isTopup()) {
            return Volume::from(Unit::TOPUP_VOLUME_ML);
        }

        if ($unit->getAsEnum() === null) {
            return null;
        }

        return Volume::from($amountWithUnits->convertTo(Unit::from('ml'))->amountMin);
    }

    /**
     * @param list<float> $values
     */
    private static function getMedian(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2 === 1) {
            return (float) $values[$middle];
        }

        return (($values[$middle - 1] + $values[$middle]) / 2);
    }

    /**
     * @param array<int, WorkshopIngredientInfo> $ingredientInfo
     * @param array<int, int|null> $parentIds
     *
     * @return array{0: int, 1: string|null}
     */
    private static function getRootCategory(int $ingredientId, array $ingredientInfo, array $parentIds): array
    {
        $current = $ingredientId;
        $rootId = $ingredientId;
        $guard = 0;

        while ($guard < 20) {
            $parentId = $parentIds[$current] ?? null;
            if ($parentId === null) {
                break;
            }

            $current = $parentId;
            $rootId = $parentId;
            $guard++;
        }

        if (!isset($ingredientInfo[$rootId])) {
            return [$rootId, null];
        }

        return [$rootId, $ingredientInfo[$rootId]->name];
    }
}
