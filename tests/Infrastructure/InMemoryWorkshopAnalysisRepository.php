<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use BarAssistant\Domain\Workshop\WorkshopIngredientInfo;
use BarAssistant\Domain\Workshop\WorkshopCandidateCocktail;
use BarAssistant\Domain\Workshop\WorkshopAnalysisRepository;

final class InMemoryWorkshopAnalysisRepository implements WorkshopAnalysisRepository
{
    /**
     * @var WorkshopCandidateCocktail[]
     */
    public array $candidates = [];

    /**
     * @var array<int, WorkshopIngredientInfo>
     */
    public array $ingredientInfos = [];

    /**
     * @var array<int, int|null>
     */
    public array $parentIds = [];

    /**
     * @var array<int, list<int>>
     */
    public array $substituteMap = [];

    /**
     * @var list<int>
     */
    public array $shelfIngredientIds = [];

    public StandardDrinkRegion $region = StandardDrinkRegion::Uk;

    #[\Override]
    public function findCandidateCocktails(BarId $barId): array
    {
        return $this->candidates;
    }

    #[\Override]
    public function findIngredientInfos(BarId $barId): array
    {
        return $this->ingredientInfos;
    }

    #[\Override]
    public function findParentIngredientIds(BarId $barId): array
    {
        return $this->parentIds;
    }

    #[\Override]
    public function findSubstituteMap(BarId $barId): array
    {
        return $this->substituteMap;
    }

    #[\Override]
    public function findBarShelfIngredientIds(BarId $barId): array
    {
        return $this->shelfIngredientIds;
    }

    #[\Override]
    public function findStandardDrinkRegion(BarId $barId): StandardDrinkRegion
    {
        return $this->region;
    }
}
