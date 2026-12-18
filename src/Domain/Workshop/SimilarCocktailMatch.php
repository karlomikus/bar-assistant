<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

final readonly class SimilarCocktailMatch
{
    /**
     * @param list<int> $sharedIngredientIds Candidate cocktail ingredient IDs that match the draft
     * @param list<int> $missingFromDraft Candidate cocktail ingredient IDs missing from the draft
     * @param list<int> $extraInDraft Draft ingredient IDs not present in the candidate cocktail
     */
    public function __construct(
        public int $cocktailId,
        public string $name,
        public float $score,
        public array $sharedIngredientIds,
        public array $missingFromDraft,
        public array $extraInDraft,
    ) {
    }
}
