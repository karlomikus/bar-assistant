<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\AmountWithUnits;

final readonly class SuggestedIngredient
{
    public function __construct(
        public int $ingredientId,
        public string $name,
        public float $score,
        public ?AmountWithUnits $typicalAmountWithUnits,
        public ?int $rootCategoryId,
        public ?string $rootCategoryName,
        public bool $inBarShelf,
    ) {
    }
}
