<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\UserShoppingList
 */
#[OA\Schema(
    schema: 'ShoppingList',
    description: 'Shopping list resource',
    properties: [
        'ingredient' => new OA\Schema(ref: IngredientBasicResource::class),
        'quantity' => new OA\Schema(type: 'integer', nullable: true, example: 3),
    ],
    required: ['ingredient', 'quantity']
)]
class UserShoppingListResource extends JsonResource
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
            'ingredient' => new IngredientBasicResource($this->ingredient),
            'quantity' => $this->quantity,
        ];
    }
}
