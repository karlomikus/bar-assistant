<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Cocktail\CocktailId;

final readonly class WorkshopCandidateCocktail
{
    /**
     * @param WorkshopCandidateIngredient[] $ingredients
     */
    public function __construct(
        public CocktailId $cocktailId,
        public Name $name,
        public array $ingredients,
    ) {
    }
}
