<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Bar\StandardDrinkRegion;

/**
 * Read-side port used by the workshop analysis services. All data is
 * scoped to a single bar and loaded in bulk to keep analysis a single
 * pass over in-memory collections.
 */
interface WorkshopAnalysisRepository
{
    /**
     * All cocktails in the bar with their (required and optional)
     * ingredients, used as the candidate pool for similarity scoring
     * and co-occurrence suggestions.
     *
     * @return WorkshopCandidateCocktail[]
     */
    public function findCandidateCocktails(BarId $barId): array;

    /**
     * Ingredient metadata for the whole bar, keyed by ingredient ID.
     *
     * @return array<int, WorkshopIngredientInfo>
     */
    public function findIngredientInfos(BarId $barId): array;

    /**
     * Direct parent ingredient ID for every ingredient in the bar.
     *
     * @return array<int, int|null>
     */
    public function findParentIngredientIds(BarId $barId): array;

    /**
     * Known substitutes (both directions) per ingredient ID.
     *
     * @return array<int, list<int>>
     */
    public function findSubstituteMap(BarId $barId): array;

    /**
     * Ingredient IDs currently stocked in the bar shelf, including
     * complex ("makeable") ingredients whose parts are all stocked.
     *
     * @return list<int>
     */
    public function findBarShelfIngredientIds(BarId $barId): array;

    /**
     * The standard drink unit convention configured for the bar.
     */
    public function findStandardDrinkRegion(BarId $barId): StandardDrinkRegion;
}
