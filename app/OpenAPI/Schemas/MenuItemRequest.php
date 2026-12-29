<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\Enums\MenuItemTypeEnum;

#[OA\Schema(required: ['id', 'type', 'sort', 'price', 'currency', 'is_bar_inventory_aware'])]
class MenuItemRequest
{
    public function __construct(
        #[OA\Property(schema: new OA\Schema(example: 1))]
        public int $id,
        #[OA\Property()]
        public MenuItemTypeEnum $type,
        #[OA\Property(schema: new OA\Schema(example: 1))]
        public int $sort,
        #[OA\Property(schema: new OA\Schema(example: 22.52))]
        public float $price,
        #[OA\Property(schema: new OA\Schema(example: 'EUR', format: 'ISO 4217'))]
        public string $currency,
        #[OA\Property(property: 'is_bar_inventory_aware')]
        public bool $isBarInventoryAware = false,
    ) {
    }

    /**
     * @param array<mixed> $input
     */
    public static function fromArray(array $input): self
    {
        return new self(
            id: (int) $input['id'],
            type: MenuItemTypeEnum::from($input['type']),
            sort: (int) $input['sort'],
            price: (float) $input['price'],
            currency: $input['currency'] ?? 'EUR',
            isBarInventoryAware: $input['is_bar_inventory_aware'] ?? false,
        );
    }
}
