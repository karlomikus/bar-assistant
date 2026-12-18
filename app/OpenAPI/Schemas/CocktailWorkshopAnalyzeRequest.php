<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema()]
readonly class CocktailWorkshopAnalyzeRequest
{
    /**
     * @param CocktailWorkshopIngredientRequest[] $ingredients
     */
    public function __construct(
        #[OAT\Property(property: 'cocktail_method_id', nullable: true, example: 1)]
        public ?int $methodId = null,
        #[OAT\Property(property: 'glass_id', nullable: true, example: 1)]
        public ?int $glassId = null,
        #[OAT\Property(property: 'only_bar_shelf', example: false, description: 'Only suggest ingredients that are available in the bar shelf')]
        public bool $onlyBarShelf = false,
        #[OAT\Property(example: 10)]
        public int $similarLimit = 10,
        #[OAT\Property(example: 20)]
        public int $suggestionsLimit = 20,
        #[OAT\Property(items: new OAT\Items(type: CocktailWorkshopIngredientRequest::class))]
        public array $ingredients = [],
    ) {
    }
}
