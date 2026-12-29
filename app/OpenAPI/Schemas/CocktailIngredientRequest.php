<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['ingredient_id', 'amount', 'units'])]
readonly class CocktailIngredientRequest
{
    /**
     * @param CocktailIngredientSubstituteRequest[] $substitutes
     */
    public function __construct(
        #[OA\Property(property: 'ingredient_id')]
        public int $id,
        #[OA\Property()]
        public ?string $name,
        #[OA\Property(schema: new OA\Schema(example: 30))]
        public float $amount,
        #[OA\Property(schema: new OA\Schema(example: 'ml'))]
        public string $units,
        #[OA\Property()]
        public int $sort = 0,
        #[OA\Property()]
        public bool $optional = false,
        #[OA\Property(property: 'is_specified', schema: new OA\Schema(description: 'Ignores descendants as possible substitutes'))]
        public bool $isSpecified = false,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: CocktailIngredientSubstituteRequest::class)))]
        public array $substitutes = [],
        #[OA\Property(property: 'amount_max', schema: new OA\Schema(example: 60))]
        public ?float $amountMax = null,
        #[OA\Property()]
        public ?string $note = null,
    ) {
    }

    /**
     * @param array<mixed> $source
     */
    public static function fromArray(array $source): self
    {
        $substitutes = [];
        foreach ($source['substitutes'] ?? [] as $sub) {
            $substitutes[] = CocktailIngredientSubstituteRequest::fromArray($sub);
        }

        return new self(
            (int) $source['ingredient_id'],
            null,
            (float) $source['amount'],
            $source['units'],
            (int) $source['sort'],
            $source['optional'] ?? false,
            $source['is_specified'] ?? false,
            $substitutes,
            ($source['amount_max'] ?? null) !== null ? (float) $source['amount_max'] : null,
            $source['note'] ?? null
        );
    }
}
