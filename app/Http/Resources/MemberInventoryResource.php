<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\MemberInventory
 */
#[OA\Schema(
    schema: 'MemberInventory',
    description: 'Represents a member-owned inventory',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1),
        'name' => new OA\Schema(type: 'string', example: 'My Shelf'),
        'ingredient_count' => new OA\Schema(type: 'integer', example: 24),
    ],
    required: ['id', 'name', 'ingredient_count', 'created_at']
)]
class MemberInventoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'ingredient_count' => $this->inventory_ingredients_count ?? $this->inventoryIngredients()->count(),
        ];
    }
}
