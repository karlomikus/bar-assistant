<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure\DomainEventSubscriber;

use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\Event\DomainEvent;
use BarAssistant\Domain\Event\EventSubscriber;
use Kami\Cocktail\Services\CocktailCalculationService;
use BarAssistant\Domain\Cocktail\Event\CocktailMethodUpdated;

final class CocktailMethodUpdatedRecalculateMetricsSubscriber implements EventSubscriber
{
    public function __construct(private readonly CocktailCalculationService $cocktailCalculationService)
    {
    }

    public function handle(DomainEvent $event): void
    {
        if (!$event instanceof CocktailMethodUpdated) {
            return;
        }

        if ($event->previousDilutionPercentage === $event->currentDilutionPercentage) {
            return;
        }

        Cocktail::query()
            ->where('bar_id', $event->barId)
            ->where('cocktail_method_id', $event->methodId)
            ->get()
            ->each(function (Cocktail $cocktail): void {
                $cocktail->abv = $this->cocktailCalculationService->calculateAbv($cocktail);
                $cocktail->volume_ml = $this->cocktailCalculationService->calculateVolume($cocktail);
                $cocktail->calories = $this->cocktailCalculationService->calculateCalories($cocktail);
                $cocktail->save();
            });
    }

    public function subscribedTo(): array
    {
        return ['cocktailMethodUpdated'];
    }
}
