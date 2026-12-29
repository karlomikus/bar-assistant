<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\ValueObjects\MenuItem;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Models\Enums\MenuItemTypeEnum;

/**
 * @mixin \Kami\Cocktail\Models\MenuCategory
 */
#[OA\Schema(
    schema: 'MenuCategory',
    description: 'Menu Category resource',
    properties: [
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Category name')),
        new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1)),
        new OA\Property(property: 'is_enabled', schema: new OA\Schema(type: 'boolean', example: true)),
        new OA\Property(property: 'items', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Property(property: 'type', schema: new OA\Schema(ref: MenuItemTypeEnum::class)),
            new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Property(property: 'price', schema: new OA\Schema(ref: PriceResource::class)),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Cocktail name', description: 'Cocktail name')),
            new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Cocktail description')),
            new OA\Property(property: 'is_bar_inventory_aware', schema: new OA\Schema(type: 'boolean', example: false, description: 'Indicates if the item is in the bar inventory')),
        ], required: ['id', 'type', 'sort', 'price', 'name', 'description', 'is_bar_inventory_aware']))),
    ],
    required: ['name', 'sort', 'items']
)]
class MenuCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray($request)
    {
        return [
            'name' => $this->name,
            'sort' => $this->sort,
            'is_enabled' => (bool) $this->is_enabled,
            'items' => $this->getMenuItems()->map(static fn (MenuItem $menuItem): array => [
                'id' => $menuItem->id,
                'type' => $menuItem->type->value,
                'sort' => $menuItem->sort,
                'price' => new PriceResource($menuItem->price),
                'name' => $menuItem->name,
                'description' => $menuItem->description,
                'is_bar_inventory_aware' => $menuItem->isBarInventoryAware,
                'in_shelf' => $menuItem->inShelf,
            ])->values()->toArray(),
        ];
    }
}
