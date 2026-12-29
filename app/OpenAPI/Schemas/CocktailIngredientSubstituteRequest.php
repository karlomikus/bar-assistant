<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['ingredient_id'])]
readonly class CocktailIngredientSubstituteRequest
{
    public function __construct(
        #[OA\Property(property: 'ingredient_id')]
        public int $ingredientId,
        #[OA\Property(schema: new OA\Schema(example: 30))]
        public ?float $amount = null,
        #[OA\Property(property: 'amount_max', schema: new OA\Schema(example: 60))]
        public ?float $amountMax = null,
        #[OA\Property(schema: new OA\Schema(example: 'ml'))]
        public ?string $units = null,
    ) {
    }

    /**
     * @param array<mixed> $source
     */
    public static function fromArray(array $source): self
    {
        return new self(
            (int) $source['ingredient_id'],
            ($source['amount'] ?? null) !== null ? (float) $source['amount'] : null,
            ($source['amount_max'] ?? null) !== null ? (float) $source['amount_max'] : null,
            $source['units'] ?? null,
        );
    }
}
