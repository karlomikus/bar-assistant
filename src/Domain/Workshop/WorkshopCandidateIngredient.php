<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\AmountWithUnits;

final readonly class WorkshopCandidateIngredient
{
    public function __construct(
        public int $ingredientId,
        public string $name,
        public int $sort,
        public bool $isOptional,
        public ?AmountWithUnits $amountWithUnits,
    ) {
    }
}
