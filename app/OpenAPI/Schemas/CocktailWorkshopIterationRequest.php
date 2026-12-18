<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(description: 'Workshop trial iteration request body')]
readonly class CocktailWorkshopIterationRequest
{
    public function __construct(
        #[OAT\Property(nullable: true, example: 'Too sweet, reduce syrup next round')]
        public ?string $tastingNotes = null,
        #[OAT\Property(nullable: true, example: 4.0, minimum: 0.5, maximum: 5.0, description: 'Rating on a 0.5 step scale')]
        public ?float $rating = null,
    ) {
    }
}
