<?php

declare(strict_types=1);

namespace Kami\Cocktail\Services;

use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Cocktail\CocktailCalculator;
use BarAssistant\Domain\Cocktail\CocktailIngredient as DomainCocktailIngredient;

final readonly class CocktailCalculationService
{
    /**
     * Calculate cocktail ABV.
     * Returns null when the cocktail has no method attached, because the
     * dilution percentage of the method is required for the calculation.
     */
    public function calculateAbv(Cocktail $cocktail): ?float
    {
        $cocktail->loadMissing(['ingredients.ingredient', 'method']);

        return $this->getAbv($cocktail)?->toFloat();
    }

    /**
     * Calculate approximate cocktail volume in milliliters.
     */
    public function calculateVolume(Cocktail $cocktail): float
    {
        $cocktail->loadMissing(['ingredients.ingredient', 'method']);

        return CocktailCalculator::calculateVolume($this->mapIngredients($cocktail), $this->getDilution($cocktail));
    }

    /**
     * Calculate standard alcohol units, derived from the persisted ABV and
     * volume, using the region convention configured on the bar the
     * cocktail belongs to.
     */
    public function calculateAlcoholUnits(Cocktail $cocktail): float
    {
        $cocktail->loadMissing('bar');

        return CocktailCalculator::calculateAlcoholUnits(
            (float) $cocktail->volume_ml,
            $cocktail->abv !== null ? ABV::from((float) $cocktail->abv) : null,
            $this->getStandardDrinkRegion($cocktail),
        );
    }

    /**
     * Calculate approximate calorie content. Only alcohol calories are counted.
     */
    public function calculateCalories(Cocktail $cocktail): int
    {
        $cocktail->loadMissing(['ingredients.ingredient', 'method']);

        return CocktailCalculator::calculateCalories(
            $this->calculateVolume($cocktail),
            $this->getAbv($cocktail),
        );
    }

    private function getAbv(Cocktail $cocktail): ?ABV
    {
        return CocktailCalculator::calculateAbv($this->mapIngredients($cocktail), $this->getDilution($cocktail));
    }

    /**
     * @return DomainCocktailIngredient[]
     */
    private function mapIngredients(Cocktail $cocktail): array
    {
        $ingredients = [];
        foreach ($cocktail->ingredients as $cocktailIngredient) {
            $ingredients[] = DomainCocktailIngredient::create(
                ingredientId: new IngredientId($cocktailIngredient->ingredient_id),
                amountWithUnits: AmountWithUnits::from($cocktailIngredient->amount, Unit::from($cocktailIngredient->units), $cocktailIngredient->amount_max),
                abv: ABV::from($cocktailIngredient->ingredient->strength ?? 0.0),
            );
        }

        return $ingredients;
    }

    private function getDilution(Cocktail $cocktail): ?Dilution
    {
        $method = $cocktail->method;

        return $method !== null ? Dilution::fromFloat((float) $method->dilution_percentage) : null;
    }

    private function getStandardDrinkRegion(Cocktail $cocktail): StandardDrinkRegion
    {
        $settings = $cocktail->bar?->settings;
        $region = is_array($settings) ? ($settings['standard_drink_region'] ?? null) : null;

        return is_string($region) ? (StandardDrinkRegion::tryFrom($region) ?? StandardDrinkRegion::Uk) : StandardDrinkRegion::Uk;
    }
}
