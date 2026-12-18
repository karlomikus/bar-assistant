<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop\DTO;

final readonly class AnalyzeWorkshop
{
    /**
     * @param WorkshopIngredientInput[] $ingredients
     */
    public function __construct(
        public int $barId,
        public array $ingredients = [],
        public ?int $methodId = null,
        public ?int $glassId = null,
        public bool $onlyBarShelfSuggestions = false,
        public int $similarLimit = 10,
        public int $suggestionsLimit = 20,
    ) {
    }
}
