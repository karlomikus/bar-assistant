<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Cocktail;

use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Bar\StandardDrinkRegion;

/**
 * Pure cocktail calculation logic, shared between the domain aggregate
 * and infrastructure-side services.
 */
final class CocktailCalculator
{
    /** Grams of pure ethanol per milliliter. */
    private const float PURE_ALCOHOL_DENSITY = 0.789;

    /** Average energy content of pure alcohol, in kcal per gram. */
    private const int ALCOHOL_CALORIES_PER_GRAM = 7;

    /**
     * Calculate approximate cocktail ABV.
     * Formula based on https://jeffreymorgenthaler.com/
     *
     * Returns null when no dilution is given, because the dilution
     * percentage is required for the calculation.
     *
     * @param CocktailIngredient[] $ingredients
     */
    public static function calculateAbv(array $ingredients, ?Dilution $dilution): ?ABV
    {
        if ($dilution === null) {
            return null;
        }

        $amountUsed = 0.0;
        $alcoholVolume = 0.0;
        foreach ($ingredients as $ingredient) {
            $volumeInMl = self::getIngredientVolumeInMl($ingredient);
            if ($volumeInMl === null) {
                continue;
            }

            $amountUsed += $volumeInMl;
            $alcoholVolume += ($volumeInMl * $ingredient->abv->toFloat()) / 100;
        }

        $afterDilution = ($amountUsed * $dilution->toDecimal()) + $amountUsed;

        if ($afterDilution <= 0) {
            return ABV::from(0.0);
        }

        return ABV::from(round(($alcoholVolume / $afterDilution) * 100, 2));
    }

    /**
     * Calculate approximate total cocktail volume in milliliters.
     *
     * @param CocktailIngredient[] $ingredients
     */
    public static function calculateVolume(array $ingredients, ?Dilution $dilution = null): float
    {
        $volume = 0.0;
        foreach ($ingredients as $ingredient) {
            $volumeInMl = self::getIngredientVolumeInMl($ingredient);
            if ($volumeInMl === null) {
                continue;
            }

            $volume += $volumeInMl;
        }

        return round($volume * (1 + ($dilution?->toDecimal() ?? 0.0)), 2);
    }

    /**
     * Calculate standard alcohol units for the given region convention.
     */
    public static function calculateAlcoholUnits(float $volumeMl, ?ABV $abv, StandardDrinkRegion $region): float
    {
        if ($abv === null) {
            return 0.0;
        }

        $pureAlcoholGrams = $volumeMl * ($abv->toFloat() / 100) * self::PURE_ALCOHOL_DENSITY;

        return round($pureAlcoholGrams / self::getAlcoholUnitThreshold($region), 2);
    }

    /**
     * Calculate approximate calorie content. Only alcohol calories are
     * counted; calories from sugary mixers or syrups are not included.
     */
    public static function calculateCalories(float $volumeMl, ?ABV $abv): int
    {
        if ($abv === null) {
            return 0;
        }

        return (int) floor($volumeMl * ($abv->toFloat() / 100) * self::ALCOHOL_CALORIES_PER_GRAM);
    }

    /**
     * A standard drink contains a fixed amount of pure alcohol,
     * defined per region convention (UK: 8 g, US: 14 g).
     */
    private static function getAlcoholUnitThreshold(StandardDrinkRegion $region): float
    {
        return $region === StandardDrinkRegion::Us ? 14.0 : 8.0;
    }

    private static function getIngredientVolumeInMl(CocktailIngredient $ingredient): ?float
    {
        $amountWithUnits = $ingredient->amountWithUnits;

        if ($amountWithUnits->units->isTopup()) {
            return Unit::TOPUP_VOLUME_ML;
        }

        if ($amountWithUnits->units->getAsEnum() === null) {
            return null;
        }

        return $amountWithUnits->convertTo(Unit::from('ml'))->amountMin;
    }
}
