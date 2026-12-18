<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Cocktail\CocktailCalculator;
use BarAssistant\Domain\Cocktail\CocktailIngredient;

/**
 * Computes live "drink telemetry" for a workshop draft: ABV, volumes,
 * alcohol units, calories, the visual ratio bar, glass fit, taste
 * descriptor aggregation and bar-shelf coverage. Pure and deterministic.
 */
final class WorkshopMetricsCalculator
{
    /** Glass fill thresholds (percentage of glass volume after dilution). */
    private const float GLASS_FIT_UNDER_THRESHOLD = 75.0;
    private const float GLASS_FIT_OVERFLOW_THRESHOLD = 110.0;

    /**
     * @param WorkshopIngredient[] $ingredients
     * @param array<int, WorkshopIngredientInfo> $ingredientInfo
     * @param list<int> $shelfIngredientIds
     */
    public static function calculate(
        array $ingredients,
        array $ingredientInfo,
        ?Dilution $dilution,
        ?Volume $glassVolumeMl,
        StandardDrinkRegion $region,
        array $shelfIngredientIds,
    ): WorkshopMetrics {
        $calculatorIngredients = [];
        $ratioEntries = [];
        $traceIngredients = [];
        $totalVolumeMl = Volume::zero();

        foreach ($ingredients as $ingredient) {
            $info = $ingredient->ingredientId !== null ? ($ingredientInfo[$ingredient->ingredientId->value] ?? null) : null;

            $calculatorIngredients[] = CocktailIngredient::create(
                ingredientId: $ingredient->ingredientId ?? new IngredientId(0),
                amountWithUnits: $ingredient->amountWithUnits,
                abv: $info !== null ? $info->abv : ABV::from(0.0),
                isOptional: $ingredient->isOptional,
                sortIndex: $ingredient->sortIndex,
                note: $ingredient->note,
            );

            $volumeMl = self::getVolumeInMl($ingredient->amountWithUnits);
            $ingredientName = $info !== null ? $info->name : ($ingredient->note ?? 'Unfilled ingredient');

            if ($volumeMl === null) {
                $traceIngredients[] = new WorkshopTraceIngredient(
                    ingredientId: $ingredient->ingredientId?->value,
                    name: $ingredientName,
                    amountWithUnits: $ingredient->amountWithUnits,
                );

                continue;
            }

            $totalVolumeMl = $totalVolumeMl->add($volumeMl);
            $ratioEntries[$ingredient->sortIndex] = [
                'entry' => new WorkshopRatioEntry(
                    ingredientId: $ingredient->ingredientId?->value,
                    name: $ingredientName,
                    color: $info?->color,
                    volumeMl: Volume::from(round($volumeMl->toMl(), 2)),
                    percentage: 0.0,
                ),
                'volume' => $volumeMl,
            ];
        }

        $abv = CocktailCalculator::calculateAbv($calculatorIngredients, $dilution);
        $dilutedVolumeMl = Volume::from(CocktailCalculator::calculateVolume($calculatorIngredients, $dilution));
        $preDilutionVolumeMl = Volume::from(round(CocktailCalculator::calculateVolume($calculatorIngredients), 2));

        $ratioBar = self::buildRatioBar($ratioEntries, $totalVolumeMl);
        $glassFit = self::getGlassFit($glassVolumeMl, $dilutedVolumeMl);
        $tasteDescriptors = self::getTasteDescriptors($ratioEntries, $ingredientInfo);

        $missingFromShelf = [];
        $inShelf = array_flip($shelfIngredientIds);
        foreach ($ingredients as $ingredient) {
            if ($ingredient->ingredientId !== null && !isset($inShelf[$ingredient->ingredientId->value])) {
                $missingFromShelf[] = $ingredient->ingredientId->value;
            }
        }

        return new WorkshopMetrics(
            abv: $abv,
            volumeMl: $preDilutionVolumeMl,
            dilutedVolumeMl: $dilutedVolumeMl,
            alcoholUnits: CocktailCalculator::calculateAlcoholUnits($dilutedVolumeMl->toMl(), $abv, $region),
            calories: CocktailCalculator::calculateCalories($dilutedVolumeMl->toMl(), $abv),
            ratioBar: $ratioBar,
            traceIngredients: $traceIngredients,
            glassFit: $glassFit,
            tasteDescriptors: $tasteDescriptors,
            missingFromShelfIngredientIds: $missingFromShelf,
        );
    }

    /**
     * @param array<int, array{entry: WorkshopRatioEntry, volume: Volume}> $ratioEntries
     *
     * @return WorkshopRatioEntry[]
     */
    private static function buildRatioBar(array $ratioEntries, Volume $totalVolumeMl): array
    {
        ksort($ratioEntries);

        $ratioBar = [];
        foreach ($ratioEntries as $entry) {
            $data = $entry['entry'];
            $percentage = $totalVolumeMl->toMl() > 0.0 ? round(($entry['volume']->toMl() / $totalVolumeMl->toMl()) * 100, 1) : 0.0;

            $ratioBar[] = new WorkshopRatioEntry(
                ingredientId: $data->ingredientId,
                name: $data->name,
                color: $data->color,
                volumeMl: $data->volumeMl,
                percentage: $percentage,
            );
        }

        return $ratioBar;
    }

    private static function getGlassFit(?Volume $glassVolumeMl, Volume $dilutedVolumeMl): ?WorkshopGlassFit
    {
        if ($glassVolumeMl === null || $glassVolumeMl->toMl() <= 0.0) {
            return null;
        }

        $fillPercentage = round(($dilutedVolumeMl->toMl() / $glassVolumeMl->toMl()) * 100, 1);

        if ($fillPercentage < self::GLASS_FIT_UNDER_THRESHOLD) {
            $status = 'under';
        } elseif ($fillPercentage <= self::GLASS_FIT_OVERFLOW_THRESHOLD) {
            $status = 'good';
        } else {
            $status = 'overflow';
        }

        return new WorkshopGlassFit(
            glassVolumeMl: $glassVolumeMl,
            dilutedVolumeMl: Volume::from(round($dilutedVolumeMl->toMl(), 2)),
            fillPercentage: $fillPercentage,
            status: $status,
        );
    }

    /**
     * Volume-weighted taste descriptors of the draft ingredients,
     * strongest first (max 5).
     *
     * @param array<int, array{entry: WorkshopRatioEntry, volume: Volume}> $ratioEntries
     * @param array<int, WorkshopIngredientInfo> $ingredientInfo
     *
     * @return list<string>
     */
    private static function getTasteDescriptors(array $ratioEntries, array $ingredientInfo): array
    {
        $descriptorVolumes = [];
        foreach ($ratioEntries as $entry) {
            $ingredientId = $entry['entry']->ingredientId;
            if ($ingredientId === null || !isset($ingredientInfo[$ingredientId])) {
                continue;
            }

            foreach ($ingredientInfo[$ingredientId]->tasteDescriptors as $descriptor) {
                $descriptorVolumes[$descriptor] = ($descriptorVolumes[$descriptor] ?? 0.0) + $entry['volume']->toMl();
            }
        }

        uksort($descriptorVolumes, static fn (string $a, string $b) => $descriptorVolumes[$b] <=> $descriptorVolumes[$a] ?: strcasecmp($a, $b));
        $descriptors = array_keys($descriptorVolumes);

        return array_slice($descriptors, 0, 5);
    }

    private static function getVolumeInMl(AmountWithUnits $amountWithUnits): ?Volume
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
}
