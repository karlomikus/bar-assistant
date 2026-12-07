<?php

declare(strict_types=1);

namespace Tests\Integration;

use Tests\TestCase;
use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use BarAssistant\Domain\Cocktail\CocktailCalculator;
use Kami\Cocktail\Services\CocktailCalculationService;

final class CocktailCalculationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_derives_alcohol_units_from_persisted_values(): void
    {
        $membership = $this->setupBarMembership();
        $membership->bar->settings = array_merge($membership->bar->settings ?? [], ['standard_drink_region' => 'us']);
        $membership->bar->save();
        $cocktail = Cocktail::factory()->recycle($membership->bar)->create([
            'abv' => 40.91,
            'volume_ml' => 33.0,
        ]);

        $derived = $this->app->make(CocktailCalculationService::class)->calculateAlcoholUnitsFromPersisted($cocktail);
        $expected = CocktailCalculator::calculateAlcoholUnits(33.0, ABV::from(40.91), StandardDrinkRegion::Us);

        $this->assertSame($expected, $derived);
        $this->assertSame(0.76, $derived);
    }

    public function test_it_defaults_to_uk_region_when_bar_has_no_setting(): void
    {
        $membership = $this->setupBarMembership();
        $cocktail = Cocktail::factory()->recycle($membership->bar)->create([
            'abv' => 40.91,
            'volume_ml' => 33.0,
        ]);

        $derived = $this->app->make(CocktailCalculationService::class)->calculateAlcoholUnitsFromPersisted($cocktail);
        $expected = CocktailCalculator::calculateAlcoholUnits(33.0, ABV::from(40.91), StandardDrinkRegion::Uk);

        $this->assertSame($expected, $derived);
    }

    public function test_it_returns_null_when_persisted_inputs_are_missing(): void
    {
        $membership = $this->setupBarMembership();
        $cocktail = Cocktail::factory()->recycle($membership->bar)->create([
            'abv' => 40.91,
            'volume_ml' => null,
        ]);

        $derived = $this->app->make(CocktailCalculationService::class)->calculateAlcoholUnitsFromPersisted($cocktail);

        $this->assertNull($derived);
    }
}
