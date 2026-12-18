<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Color;

final readonly class WorkshopIngredientInfo
{
    /**
     * @param list<string> $tasteDescriptors
     */
    public function __construct(
        public int $ingredientId,
        public string $name,
        public ?Color $color,
        public ?int $parentIngredientId,
        public ABV $abv,
        public array $tasteDescriptors,
    ) {
    }
}
