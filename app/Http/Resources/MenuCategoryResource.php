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
        'name' => new OA\Schema(type: 'string', example: 'Category name'),
        'sort' => new OA\Schema(type: 'integer', example: 1),
        'is_enabled' => new OA\Schema(type: 'boolean', example: true),
        'items' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            'id' => new OA\Schema(type: 'integer', example: 1),
            'type' => new OA\Schema(ref: MenuItemTypeEnum::class),
            'sort' => new OA\Schema(type: 'integer', example: 1),
            'price' => new OA\Schema(ref: PriceResource::class),
            'name' => new OA\Schema(type: 'string', example: 'Cocktail name', description: 'Cocktail name'),
            'description' => new OA\Schema(type: 'string', nullable: true, example: 'Cocktail description'),
            'is_bar_inventory_aware' => new OA\Schema(type: 'boolean', example: false, description: 'Indicates if the item is in the bar inventory'),
        ], required: ['id', 'type', 'sort', 'price', 'name', 'description', 'is_bar_inventory_aware'])),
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
