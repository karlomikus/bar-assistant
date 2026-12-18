<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Volume;

final readonly class WorkshopMetrics
{
    /**
     * @param WorkshopRatioEntry[] $ratioBar
     * @param WorkshopTraceIngredient[] $traceIngredients
     * @param list<string> $tasteDescriptors
     * @param list<int> $missingFromShelfIngredientIds
     */
    public function __construct(
        public ?ABV $abv,
        public Volume $volumeMl,
        public Volume $dilutedVolumeMl,
        public float $alcoholUnits,
        public int $calories,
        public array $ratioBar,
        public array $traceIngredients,
        public ?WorkshopGlassFit $glassFit,
        public array $tasteDescriptors,
        public array $missingFromShelfIngredientIds,
    ) {
    }
}
