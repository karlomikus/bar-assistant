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
        new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1, description: 'Sort order of the ingredient')),
        new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', example: 30, format: 'float', description: 'Amount of the ingredient')),
        new OA\Property(property: 'amount_max', schema: new OA\Schema(type: 'number', example: 60, format: 'float', description: 'Amount of the ingredient', nullable: true)),
        new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', description: 'Units of the ingredient')),
        new OA\Property(property: 'optional', schema: new OA\Schema(type: 'boolean', example: false, description: 'Is the ingredient optional')),
        new OA\Property(property: 'ingredient', schema: new OA\Schema(ref: IngredientBasicResource::class, description: 'Ingredient information')),
        new OA\Property(property: 'substitutes', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailIngredientSubstituteResource::class), description: 'Substitutes for the ingredient')),
        new OA\Property(property: 'variants_in_shelf', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientBasicResource::class), description: 'Variants of the ingredient in the shelf')),
        new OA\Property(property: 'note', schema: new OA\Schema(type: 'string', example: 'Additional notes', description: 'Additional notes about the ingredient', nullable: true)),
        new OA\Property(property: 'is_specified', schema: new OA\Schema(type: 'boolean', example: false, description: 'Is the ingredient specified (ignores variants in matching)')),
        new OA\Property(property: 'formatted', schema: new OA\Schema(ref: AmountFormats::class)),
        new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf')),
        new OA\Property(property: 'in_bar_shelf_as_substitute', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a substitute')),
        new OA\Property(property: 'in_bar_shelf_as_complex_ingredient', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a complex ingredient')),
        new OA\Property(property: 'in_bar_shelf_as_variant', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the ingredient in the bar shelf as a variant')),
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
