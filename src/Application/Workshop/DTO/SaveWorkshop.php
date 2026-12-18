<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop\DTO;

/**
 * Payload for creating or updating a workshop draft.
 */
final readonly class SaveWorkshop
{
    /**
     * @param WorkshopIngredientInput[] $ingredients
     */
    public function __construct(
        public int $barId,
        public int $memberId,
        public string $name,
        public ?string $notes = null,
        public ?int $methodId = null,
        public ?int $glassId = null,
        public ?int $parentCocktailId = null,
        public ?string $templateKey = null,
        public array $ingredients = [],
    ) {
    }
}
