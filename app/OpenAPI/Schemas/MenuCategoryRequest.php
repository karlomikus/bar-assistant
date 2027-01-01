<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['name', 'sort', 'items'])]
class MenuCategoryRequest
{
    /**
     * @param array<MenuItemRequest> $items
     */
    public function __construct(
        #[OA\Property(schema: new OA\Schema(example: 1))]
        public int $sort,
        #[OA\Property()]
        public string $name,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: MenuItemRequest::class)))]
        public array $items = [],
        #[OA\Property()]
        public bool $isEnabled = true,
    ) {
    }

    /**
     * @param array<mixed> $input
     */
    public static function fromArray(array $input): self
    {
        $items = [];
        foreach ($input['items'] as $formItem) {
            $items[] = MenuItemRequest::fromArray($formItem);
        }

        return new self(
            sort: (int) $input['sort'],
            name: $input['name'],
            items: $items,
            isEnabled: (bool) ($input['is_enabled'] ?? true),
        );
    }
}
