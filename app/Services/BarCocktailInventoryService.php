<?php

declare(strict_types=1);

namespace Kami\Cocktail\Services;

use Kami\Cocktail\Models\Bar;
use Illuminate\Support\Collection;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\CocktailIngredient;
use BarAssistant\Application\Cocktail\ShelfCocktailService;
use BarAssistant\Application\Cocktail\DTO\FindShelfCocktails;

/**
 * Single entry point for "what cocktails can be made from a set of ingredients".
 *
 * Memoized per request (bound as a scoped instance) so that repeated lookups
 * within the same request — filters, menu item checks, stats — share one query.
 */
final class BarCocktailInventoryService
{
    /** @var array<string, Collection<int, int>> */
    private array $cocktailInventoryCache = [];

    public function __construct(
        private readonly ShelfCocktailService $shelfCocktailService,
    ) {
    }

    /**
     * All cocktails makeable from the bar's shelf ingredients.
     *
     * @return Collection<int, int>
     */
    public function getInStockCocktails(Bar $bar): Collection
    {
        return $this->getCocktailsByIngredients(
            $bar->id,
            $bar->shelfIngredients->pluck('ingredient_id')->all(),
        );
    }

    /**
     * All cocktails makeable from the given ingredients.
     *
     * @param array<int, int> $ingredientIds
     * @return Collection<int, int>
     */
    public function getCocktailsByIngredients(int $barId, array $ingredientIds, ?int $limit = null, bool $matchComplexIngredients = true): Collection
    {
        sort($ingredientIds);

        $cacheKey = sprintf('%d_%s_%s_%s', $barId, md5(implode(',', $ingredientIds)), (string) $limit, (string) $matchComplexIngredients);

        if (array_key_exists($cacheKey, $this->cocktailInventoryCache)) {
            return $this->cocktailInventoryCache[$cacheKey];
        }

        $cocktailIds = $this->shelfCocktailService->findShelfCocktails(new FindShelfCocktails(
            barId: $barId,
            ingredientIds: $ingredientIds,
            matchComplexIngredients: $matchComplexIngredients,
            limit: $limit,
        ));

        return $this->cocktailInventoryCache[$cacheKey] = collect($cocktailIds);
    }

    /**
     * Whether the cocktail can be made from its bar's shelf ingredients.
     *
     * An empty shelf only supports cocktails made entirely of optional ingredients.
     */
    public function isCocktailInStock(Cocktail $cocktail): bool
    {
        $shelfIngredientIds = $cocktail->bar->shelfIngredients->pluck('ingredient_id')->unique()->values()->all();

        if (count($shelfIngredientIds) === 0) {
            return $cocktail->ingredients->every(fn (CocktailIngredient $cocktailIngredient): bool => $cocktailIngredient->optional);
        }

        return $this->getInStockCocktails($cocktail->bar)->contains($cocktail->id);
    }
}
