<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\AmountWithUnits;

final readonly class WorkshopTraceIngredient
{
    public function __construct(
        public ?int $ingredientId,
        public string $name,
        public AmountWithUnits $amountWithUnits,
    ) {
    }
}
