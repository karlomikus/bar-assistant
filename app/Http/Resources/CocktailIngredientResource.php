<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailIngredient
 */
#[OA\Schema(
    schema: 'CocktailIngredient',
    description: 'Cocktail ingredient',
    properties: [
        'sort' => new OA\Schema(type: 'integer', example: 1, description: 'Sort order of the ingredient'),
        'amount' => new OA\Schema(type: 'number', example: 30, format: 'float', description: 'Amount of the ingredient'),
        'amount_max' => new OA\Schema(type: 'number', example: 60, format: 'float', description: 'Amount of the ingredient', nullable: true),
        'units' => new OA\Schema(type: 'string', example: 'ml', description: 'Units of the ingredient'),
        'optional' => new OA\Schema(type: 'boolean', example: false, description: 'Is the ingredient optional'),
        'ingredient' => new OA\Schema(ref: IngredientBasicResource::class, description: 'Ingredient information'),
        'substitutes' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailIngredientSubstituteResource::class), description: 'Substitutes for the ingredient'),
        'variants_in_shelf' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientBasicResource::class), description: 'Variants of the ingredient in the shelf'),
        'note' => new OA\Schema(type: 'string', example: 'Additional notes', description: 'Additional notes about the ingredient', nullable: true),
        'is_specified' => new OA\Schema(type: 'boolean', example: false, description: 'Is the ingredient specified (ignores variants in matching)'),
        'formatted' => new OA\Schema(ref: AmountFormats::class),
        'in_bar_shelf' => new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf'),
        'in_bar_shelf_as_substitute' => new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a substitute'),
        'in_bar_shelf_as_complex_ingredient' => new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a complex ingredient'),
        'in_bar_shelf_as_variant' => new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a variant'),
    ],
    required: ['ingredient', 'sort', 'amount', 'units', 'formatted', 'is_specified', 'note']
)]
class CocktailIngredientResource extends JsonResource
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
            'sort' => $this->sort,
            'amount' => $this->amount,
            'amount_max' => $this->amount_max,
            'units' => $this->units,
            'optional' => (bool) $this->optional,
            'ingredient' => new IngredientBasicResource($this->ingredient),
            'substitutes' => CocktailIngredientSubstituteResource::collection($this->whenLoaded('substitutes')),
            'variants_in_shelf' => $this->when($this->ingredient->relationLoaded('descendants'), fn () => IngredientBasicResource::collection($this->ingredient->barShelfVariants())),
            'note' => $this->note,
            'is_specified' => (bool) $this->is_specified,
            'formatted' => new AmountFormats($this->resource),
            'in_bar_shelf' => $this->when(
                $this->relationLoaded('ingredient'),
                fn () => $this->ingredient->barHasInShelf()
            ),
            'in_bar_shelf_as_substitute' => $this->when(
                $this->relationLoaded('substitutes'),
                fn () => $this->barHasInShelfAsSubstitute()
            ),
            'in_bar_shelf_as_complex_ingredient' => $this->when(
                $this->ingredient->relationLoaded('ingredientParts'),
                fn () => $this->ingredient->barHasInShelfAsComplexIngredient()
            ),
            'in_bar_shelf_as_variant' => $this->when(
                $this->ingredient->relationLoaded('descendants'),
                fn () => !$this->is_specified && $this->ingredient->barShelfVariants()->count() > 0
            ),
        ];
    }
}
