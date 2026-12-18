<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop\DTO;

final readonly class WorkshopIngredientInput
{
    public function __construct(
        public ?int $ingredientId,
        public float $amount,
        public string $units,
        public int $sort = 0,
        public bool $optional = false,
        public ?string $note = null,
    ) {
    }
}
