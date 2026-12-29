<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['ingredient_id', 'amount', 'units'])]
readonly class ComplexIngredientPartRequest
{
    public function __construct(
        #[OA\Property(property: 'ingredient_id', schema: new OA\Schema(example: 1))]
        public int $ingredientId,
        #[OA\Property(schema: new OA\Schema(example: 200.0))]
        public float $amount,
        #[OA\Property(property: 'amount_max', schema: new OA\Schema(example: null, nullable: true))]
        public ?float $amountMax = null,
        #[OA\Property(schema: new OA\Schema(example: 'ml'))]
        public string $units = 'unit',
        #[OA\Property(schema: new OA\Schema(example: 'freshly squeezed', nullable: true))]
        public ?string $note = null,
    ) {
    }

    /**
     * @param array<string, mixed> $source
     */
    public static function fromArray(array $source): self
    {
        $ingredientId = is_numeric($source['ingredient_id'] ?? null) ? (int) $source['ingredient_id'] : 0;
        $amount = is_numeric($source['amount'] ?? null) ? (float) $source['amount'] : 0.0;
        $amountMax = is_numeric($source['amount_max'] ?? null) ? (float) $source['amount_max'] : null;
        $units = isset($source['units']) && is_string($source['units']) ? $source['units'] : 'unit';
        $note = isset($source['note']) && is_string($source['note']) ? $source['note'] : null;

        return new self($ingredientId, $amount, $amountMax, $units, $note);
    }
}
