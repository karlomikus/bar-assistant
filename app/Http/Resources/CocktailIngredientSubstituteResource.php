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
        'ingredient' => new OA\Schema(ref: IngredientBasicResource::class),
        'amount' => new OA\Schema(type: 'number', example: 30, nullable: true),
        'amount_max' => new OA\Schema(type: 'number', example: 60, nullable: true),
        'units' => new OA\Schema(type: 'string', example: 'ml', nullable: true),
        'in_bar_shelf' => new OA\Schema(type: 'boolean', example: true),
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
