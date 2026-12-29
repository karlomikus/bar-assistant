<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\PriceCategory;

#[OA\Schema(required: ['price_category_id', 'price', 'amount', 'units'])]
readonly class IngredientPriceRequest
{
    public function __construct(
        #[OA\Property(property: 'price_category_id')]
        public int $priceCategoryId,
        #[OA\Property()]
        public float $price,
        #[OA\Property()]
        public float $amount,
        #[OA\Property()]
        public string $units,
        #[OA\Property()]
        public ?string $description = null,
    ) {
    }

    /**
     * @param array<mixed> $source
     */
    public static function fromArray(array $source): self
    {
        $category = PriceCategory::findOrFail((int) $source['price_category_id']);

        return new self(
            (int) $category->id,
            (float) $source['price'],
            (float) $source['amount'],
            $source['units'],
            $source['description'] ?? null,
        );
    }
}
