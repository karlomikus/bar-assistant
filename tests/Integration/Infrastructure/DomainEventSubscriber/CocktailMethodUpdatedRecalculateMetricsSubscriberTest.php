<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\DomainEventSubscriber;

use Tests\TestCase;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\CocktailMethod;
use Kami\Cocktail\Models\CocktailIngredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kami\Cocktail\Services\CocktailCalculationService;
use BarAssistant\Domain\Cocktail\Event\CocktailMethodUpdated;
use Kami\Cocktail\Infrastructure\DomainEventSubscriber\CocktailMethodUpdatedRecalculateMetricsSubscriber;

final class CocktailMethodUpdatedRecalculateMetricsSubscriberTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recalculates_metrics_when_dilution_changes(): void
    {
        $membership = $this->setupBarMembership();
        $method = CocktailMethod::factory()->recycle($membership->bar)->create(['dilution_percentage' => 20.0]);
        $ingredient = Ingredient::factory()->recycle($membership->bar)->create(['strength' => 40.0]);
        $cocktail = Cocktail::factory()->recycle($membership->bar)->create([
            'cocktail_method_id' => $method->id,
            'abv' => 0.0,
            'volume_ml' => null,
            'calories' => null,
        ]);
        CocktailIngredient::factory()->for($cocktail)->for($ingredient)->create([
            'amount' => 60,
            'amount_max' => null,
            'units' => 'ml',
        ]);

        $subscriber = $this->app->make(CocktailMethodUpdatedRecalculateMetricsSubscriber::class);
        $subscriber->handle(new CocktailMethodUpdated(
            barId: $membership->bar_id,
            methodId: $method->id,
            previousDilutionPercentage: 10.0,
            currentDilutionPercentage: 20.0,
        ));

        $cocktail->refresh();
        $calculationService = $this->app->make(CocktailCalculationService::class);

        $this->assertNotNull($cocktail->abv);
        $this->assertSame($calculationService->calculateAbv($cocktail), $cocktail->abv);
        $this->assertSame($calculationService->calculateVolume($cocktail), $cocktail->volume_ml);
        $this->assertSame($calculationService->calculateCalories($cocktail), $cocktail->calories);
        $this->assertSame(72.0, $cocktail->volume_ml);
        $this->assertSame(167, $cocktail->calories);
    }

    public function test_it_skips_recalculation_when_dilution_is_unchanged(): void
    {
        $membership = $this->setupBarMembership();
        $method = CocktailMethod::factory()->recycle($membership->bar)->create(['dilution_percentage' => 15.0]);
        $cocktail = Cocktail::factory()->recycle($membership->bar)->create([
            'cocktail_method_id' => $method->id,
            'abv' => 7.77,
        ]);

        $subscriber = $this->app->make(CocktailMethodUpdatedRecalculateMetricsSubscriber::class);
        $subscriber->handle(new CocktailMethodUpdated(
            barId: $membership->bar_id,
            methodId: $method->id,
            previousDilutionPercentage: 15.0,
            currentDilutionPercentage: 15.0,
        ));

        $this->assertDatabaseHas('cocktails', ['id' => $cocktail->id, 'abv' => 7.77]);
    }
}
