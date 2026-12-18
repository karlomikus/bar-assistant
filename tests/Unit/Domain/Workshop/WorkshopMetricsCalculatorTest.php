<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Workshop;

use PHPUnit\Framework\TestCase;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Color;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Workshop\WorkshopIngredientInfo;
use BarAssistant\Domain\Workshop\WorkshopMetricsCalculator;

final class WorkshopMetricsCalculatorTest extends TestCase
{
    private function getIngredientInfos(): array
    {
        return [
            10 => new WorkshopIngredientInfo(10, 'Rye Whiskey', Color::fromHexString('#c8a165'), null, ABV::from(40.0), ['boozy', 'sweet']),
            30 => new WorkshopIngredientInfo(30, 'Lemon Juice', Color::fromHexString('#fff382'), null, ABV::from(0.0), ['sour']),
            50 => new WorkshopIngredientInfo(50, 'Angostura Bitters', null, null, ABV::from(44.7), ['bitter']),
        ];
    }

    private function makeIngredient(int $ingredientId, float $amount, string $units, int $sort = 1): WorkshopIngredient
    {
        return WorkshopIngredient::create(
            ingredientId: new IngredientId($ingredientId),
            amountWithUnits: AmountWithUnits::from($amount, Unit::from($units)),
            sortIndex: $sort,
        );
    }

    public function test_calculates_abv_volume_units_and_calories_with_dilution(): void
    {
        // 40 ml @ 40% + 30 ml @ 0%, dilution 25%:
        //   pre-dilution volume = 70 ml, diluted = 87.5 ml
        //   ABV = (40 * 0.4) / 87.5 * 100 = 18.29
        //   calories = floor(87.5 * 0.182857 * 7) = 112
        //   UK units = (87.5 * 0.182857 * 0.789) / 8 = 1.58
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(30, 30, 'ml', 2)],
            $this->getIngredientInfos(),
            Dilution::fromFloat(25.0),
            glassVolumeMl: null,
            region: StandardDrinkRegion::Uk,
            shelfIngredientIds: [],
        );

        $this->assertSame(18.29, $metrics->abv?->toFloat());
        $this->assertSame(70.0, $metrics->volumeMl->toMl());
        $this->assertSame(87.5, $metrics->dilutedVolumeMl->toMl());
        $this->assertEqualsWithDelta(1.58, $metrics->alcoholUnits, 0.01);
        $this->assertSame(112, $metrics->calories);
    }

    public function test_abv_is_null_without_dilution(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml')],
            $this->getIngredientInfos(),
            dilution: null,
            glassVolumeMl: null,
            region: StandardDrinkRegion::Uk,
            shelfIngredientIds: [],
        );

        $this->assertNull($metrics->abv);
        $this->assertSame(0.0, $metrics->alcoholUnits);
        $this->assertSame(0, $metrics->calories);
    }

    public function test_unfilled_slots_and_unknown_ingredients_count_as_zero_abv(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [
                $this->makeIngredient(10, 40, 'ml'),
                WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(30.0, Unit::from('ml')), sortIndex: 2),
            ],
            $this->getIngredientInfos(),
            Dilution::fromFloat(0.0),
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        // 40 ml @ 40% over 70 ml total -> 22.86
        $this->assertSame(22.86, $metrics->abv?->toFloat());
        $this->assertSame(70.0, $metrics->dilutedVolumeMl->toMl());
    }

    public function test_builds_ratio_bar_with_percentages_sorted_by_sort_index(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(30, 30, 'ml', 2), $this->makeIngredient(10, 40, 'ml', 1)],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        $this->assertCount(2, $metrics->ratioBar);
        $this->assertSame('Rye Whiskey', $metrics->ratioBar[0]->name);
        $this->assertSame(57.1, $metrics->ratioBar[0]->percentage);
        $this->assertSame('#c8a165', $metrics->ratioBar[0]->color?->toHexString());
        $this->assertSame(42.9, $metrics->ratioBar[1]->percentage);
        $this->assertSame(100.0, array_sum(array_map(fn ($e) => $e->percentage, $metrics->ratioBar)));
    }

    public function test_non_convertible_units_become_trace_ingredients(): void
    {
        // "drop" has no conversion to ml, so it cannot be part of the ratio bar
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(50, 3, 'drop', 2)],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        $this->assertCount(1, $metrics->ratioBar);
        $this->assertCount(1, $metrics->traceIngredients);
        $this->assertSame('Angostura Bitters', $metrics->traceIngredients[0]->name);
        $this->assertSame(3.0, $metrics->traceIngredients[0]->amountWithUnits->amountMin);
        $this->assertSame('drop', $metrics->traceIngredients[0]->amountWithUnits->units->value);
        $this->assertSame(40.0, $metrics->dilutedVolumeMl->toMl());
    }

    public function test_dash_units_are_converted_to_volume(): void
    {
        // A dash converts to 0.3125 ml, so bitters end up in the ratio bar
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(50, 2, 'dash', 2)],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        $this->assertCount(2, $metrics->ratioBar);
        $this->assertSame(0.63, $metrics->ratioBar[1]->volumeMl->toMl());
        $this->assertSame(1.5, $metrics->ratioBar[1]->percentage);
        $this->assertSame([], $metrics->traceIngredients);
    }

    public function test_topup_counts_as_fixed_volume(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(30, 999, 'topup')],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        $this->assertSame(60.0, $metrics->dilutedVolumeMl->toMl());
        $this->assertSame(60.0, $metrics->ratioBar[0]->volumeMl->toMl());
    }

    public function test_glass_fit_statuses(): void
    {
        $ingredients = [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(30, 30, 'ml', 2)];
        $dilution = Dilution::fromFloat(25.0); // diluted volume = 87.5 ml

        $under = WorkshopMetricsCalculator::calculate($ingredients, $this->getIngredientInfos(), $dilution, Volume::from(200.0), StandardDrinkRegion::Uk, []);
        $good = WorkshopMetricsCalculator::calculate($ingredients, $this->getIngredientInfos(), $dilution, Volume::from(100.0), StandardDrinkRegion::Uk, []);
        $overflow = WorkshopMetricsCalculator::calculate($ingredients, $this->getIngredientInfos(), $dilution, Volume::from(75.0), StandardDrinkRegion::Uk, []);
        $noGlass = WorkshopMetricsCalculator::calculate($ingredients, $this->getIngredientInfos(), $dilution, null, StandardDrinkRegion::Uk, []);

        $this->assertSame('under', $under->glassFit->status);
        $this->assertSame(43.8, $under->glassFit->fillPercentage);
        $this->assertSame('good', $good->glassFit->status);
        $this->assertSame(87.5, $good->glassFit->fillPercentage);
        $this->assertSame('overflow', $overflow->glassFit->status);
        $this->assertNull($noGlass->glassFit);
    }

    public function test_aggregates_volume_weighted_taste_descriptors(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(30, 30, 'ml', 2)],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            [],
        );

        // boozy (40 ml) and sweet (40 ml) tie -> alphabetical; sour (30 ml) last
        $this->assertSame(['boozy', 'sweet', 'sour'], $metrics->tasteDescriptors);
    }

    public function test_reports_ingredients_missing_from_shelf(): void
    {
        $metrics = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml'), $this->makeIngredient(30, 30, 'ml', 2)],
            $this->getIngredientInfos(),
            null,
            null,
            StandardDrinkRegion::Uk,
            shelfIngredientIds: [30],
        );

        $this->assertSame([10], $metrics->missingFromShelfIngredientIds);
    }

    public function test_us_region_uses_larger_standard_drink(): void
    {
        $uk = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml')],
            $this->getIngredientInfos(),
            Dilution::fromFloat(0.0),
            null,
            StandardDrinkRegion::Uk,
            [],
        );
        $us = WorkshopMetricsCalculator::calculate(
            [$this->makeIngredient(10, 40, 'ml')],
            $this->getIngredientInfos(),
            Dilution::fromFloat(0.0),
            null,
            StandardDrinkRegion::Us,
            [],
        );

        // The UK standard drink (8 g) is smaller than the US one (14 g),
        // so the same drink counts as more UK units
        $this->assertGreaterThan($us->alcoholUnits, $uk->alcoholUnits);
    }
}
