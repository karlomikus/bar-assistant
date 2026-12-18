<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop\DTO;

use BarAssistant\Domain\Workshop\WorkshopMetrics;
use BarAssistant\Domain\Workshop\SuggestedIngredient;
use BarAssistant\Domain\Workshop\SimilarCocktailMatch;

final readonly class WorkshopAnalysisResult
{
    /**
     * @param SimilarCocktailMatch[] $similarCocktails
     * @param SuggestedIngredient[] $suggestedIngredients
     */
    public function __construct(
        public WorkshopMetrics $metrics,
        public array $similarCocktails,
        public array $suggestedIngredients,
    ) {
    }
}
