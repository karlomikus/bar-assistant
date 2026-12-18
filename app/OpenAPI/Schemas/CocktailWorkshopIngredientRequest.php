<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(required: ['amount', 'units'])]
readonly class CocktailWorkshopIngredientRequest
{
    public function __construct(
        #[OAT\Property(property: 'ingredient_id', nullable: true, description: 'Unfilled template slots have no ingredient ID')]
        public ?int $ingredientId = null,
        #[OAT\Property(example: 30)]
        public float $amount = 0,
        #[OAT\Property(example: 'ml')]
        public string $units = 'ml',
        #[OAT\Property()]
        public int $sort = 0,
        #[OAT\Property()]
        public bool $optional = false,
        #[OAT\Property(nullable: true)]
        public ?string $note = null,
    ) {
    }

    /**
     * @param array<mixed> $source
     */
    public static function fromArray(array $source): self
    {
        return new self(
            ($source['ingredient_id'] ?? null) !== null ? (int) $source['ingredient_id'] : null,
            (float) ($source['amount'] ?? 0),
            (string) ($source['units'] ?? 'ml'),
            (int) ($source['sort'] ?? 0),
            (bool) ($source['optional'] ?? false),
            $source['note'] ?? null,
        );
    }
}
