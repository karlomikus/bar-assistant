<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailIngredientSubstitute
 */
#[OA\Schema(
    schema: 'CocktailIngredientSubstitute',
    description: 'Cocktail ingredient substitute',
    properties: [
        new OA\Property(property: 'ingredient', schema: new OA\Schema(ref: IngredientBasicResource::class)),
        new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', example: 30, nullable: true)),
        new OA\Property(property: 'amount_max', schema: new OA\Schema(type: 'number', example: 60, nullable: true)),
        new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', nullable: true)),
        new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: true)),
    ],
    required: ['ingredient', 'amount', 'amount_max', 'units', 'in_shelf', 'in_bar_shelf']
)]
class CocktailIngredientSubstituteResource extends JsonResource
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
            'amount' => $this->amount,
            'amount_max' => $this->amount_max,
            'units' => $this->units,
            'in_bar_shelf' => $this->barHasInShelf(),
        ];
    }
}
