<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;

final readonly class WorkshopIngredient
{
    private function __construct(
        public ?IngredientId $ingredientId,
        public AmountWithUnits $amountWithUnits,
        public int $sortIndex,
        public bool $isOptional,
        public ?string $note,
    ) {
    }

    public static function create(
        ?IngredientId $ingredientId,
        AmountWithUnits $amountWithUnits,
        int $sortIndex = 0,
        bool $isOptional = false,
        ?string $note = null,
    ): self {
        if ($amountWithUnits->amountMin < 0.0) {
            throw new DomainException('Workshop ingredient amount cannot be negative');
        }

        if (trim($amountWithUnits->units->value) === '') {
            throw new DomainException('Workshop ingredient units cannot be empty');
        }

        return new self(
            ingredientId: $ingredientId,
            amountWithUnits: $amountWithUnits,
            sortIndex: $sortIndex,
            isOptional: $isOptional,
            note: $note,
        );
    }
}
