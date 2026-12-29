<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\OpenAPI\Schemas\IngredientHierarchy;

/**
 * @mixin \Kami\Cocktail\Models\Ingredient
 */
#[OA\Schema(
    schema: 'Ingredient',
    description: 'Represents an ingredient',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the ingredient')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'vodka', description: 'The slug of the ingredient')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Vodka', description: 'The name of the ingredient')),
        new OA\Property(property: 'strength', schema: new OA\Schema(type: 'number', format: 'float', example: 40.0, description: 'The strength of the ingredient')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Vodka is a clear distilled alcoholic beverage', description: 'The description of the ingredient')),
        new OA\Property(property: 'origin', schema: new OA\Schema(type: 'string', nullable: true, example: 'Russia', description: 'The origin of the ingredient')),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-01-01T00:00:00Z', description: 'The creation date of the ingredient')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true, example: '2023-01-01T00:00:00Z', description: 'The last update date of the ingredient')),
        new OA\Property(property: 'materialized_path', schema: new OA\Schema(type: 'string', nullable: true, example: '1.2.3', description: 'The materialized path of the ingredient')),
        new OA\Property(property: 'hierarchy', schema: new OA\Schema(ref: IngredientHierarchy::class, description: 'The hierarchy of the ingredient')),
        new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'The images of the ingredient')),
        new OA\Property(property: 'color', schema: new OA\Schema(type: 'string', example: '#ffffff', description: 'The color of the ingredient', nullable: true)),
        new OA\Property(property: 'cocktails_count', schema: new OA\Schema(type: 'integer', example: 12, description: 'The number of cocktails that use this ingredient')),
        new OA\Property(property: 'cocktails_as_substitute_count', schema: new OA\Schema(type: 'integer', example: 1, description: 'Number of cocktails that use this ingredient as a substitute')),
        new OA\Property(property: 'created_user', schema: new OA\Schema(ref: UserBasicResource::class, description: 'The user who created the ingredient')),
        new OA\Property(property: 'updated_user', schema: new OA\Schema(ref: UserBasicResource::class, description: 'The user who created the ingredient', nullable: true)),
        new OA\Property(property: 'access', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'can_edit', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the user can edit the ingredient')),
            new OA\Property(property: 'can_delete', schema: new OA\Schema(type: 'boolean', example: false, description: 'Whether the user can delete the ingredient')),
        ], description: 'Access rights for the ingredient')),
        new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar has this ingredient in their shelf')),
        new OA\Property(property: 'in_bar_shelf_as_variant', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar has this ingredient in their shelf as a variant')),
        new OA\Property(property: 'in_bar_shelf_as_complex', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar has this ingredient in stock as a makeable ingredient')),
        new OA\Property(property: 'in_shopping_list', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the user has this ingredient in their shopping list')),
        new OA\Property(property: 'used_as_substitute_for', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientBasicResource::class), description: 'Ingredients that this ingredient is used as a substitute for')),
        new OA\Property(property: 'can_be_substituted_with', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientBasicResource::class), description: 'Ingredients that can be substituted with this ingredient')),
        new OA\Property(property: 'ingredient_parts', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientPartResource::class), description: 'Parts of this ingredient')),
        new OA\Property(property: 'prices', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: IngredientPriceResource::class), description: 'Prices of the ingredient')),
        new OA\Property(property: 'calculator_id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The calculator ID of the ingredient', nullable: true)),
        new OA\Property(property: 'sugar_g_per_ml', schema: new OA\Schema(type: 'number', format: 'float', example: 0.0, description: 'The sugar content of the ingredient in grams per milliliter', nullable: true)),
        new OA\Property(property: 'acidity', schema: new OA\Schema(type: 'number', format: 'float', example: 0.0, description: 'The acidity of the ingredient', nullable: true)),
        new OA\Property(property: 'distillery', schema: new OA\Schema(type: 'string', example: 'Distillery Name', description: 'The distillery of the ingredient', nullable: true)),
        new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', description: 'The units of the ingredient', nullable: true)),
        new OA\Property(property: 'rating', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'user', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: 3.5, description: 'The requesting member rating, or null when unrated')),
            new OA\Property(property: 'average', schema: new OA\Schema(type: 'number', format: 'float', example: 4.5, description: 'The average rating rounded to the nearest 0.5')),
            new OA\Property(property: 'total_votes', schema: new OA\Schema(type: 'integer', example: 3, description: 'The number of ratings')),
        ], description: 'Rating summary for the ingredient')),
        new OA\Property(property: 'taste_descriptors', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: TasteDescriptorResource::class), description: 'Taste descriptors attached to the ingredient')),
    ],
    required: ['id', 'slug', 'name', 'description', 'origin', 'color', 'created_at', 'updated_at', 'strength', 'hierarchy', 'materialized_path']
)]
class IngredientResource extends JsonResource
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
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'strength' => $this->strength,
            'description' => $this->description,
            'origin' => $this->origin,
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
            'materialized_path' => $this->materialized_path,
            'hierarchy' => [
                'root_ingredient_id' => $this->getMaterializedPath()->toArray()[0] ?? null,
                'path_to_self' => $this->when($this->relationLoaded('ancestors') && $this->parent_ingredient_id, fn () => $this->ancestors->pluck('name')->implode(' > ')),
                'parent_ingredient' => $this->whenLoaded('parentIngredient', fn () => new IngredientBasicResource($this->parentIngredient)),
                'descendants' => IngredientBasicResource::collection($this->whenLoaded('descendants')),
                'ancestors' => IngredientBasicResource::collection($this->whenLoaded('ancestors')),
            ],
            'images' => $this->when(
                $this->relationLoaded('images'),
                fn () => ImageResource::collection($this->images)
            ),
            'color' => $this->color,
            'cocktails_count' => $this->whenCounted('cocktails'),
            'cocktails_as_substitute_count' => $this->when(
                $this->relationLoaded('cocktailIngredientSubstitutes'),
                fn () => $this->cocktailsAsSubstituteIngredient()->count()
            ),
            'created_user' => new UserBasicResource($this->whenLoaded('createdUser')),
            'updated_user' => new UserBasicResource($this->whenLoaded('updatedUser')),
            'access' => $this->when(true, fn () => [
                'can_edit' => $request->user()->can('edit', $this->resource),
                'can_delete' => $request->user()->can('delete', $this->resource),
            ]),
            'in_bar_shelf' => $this->barHasInShelf(),
            'in_bar_shelf_as_variant' => $this->when($this->relationLoaded('descendants'), fn () => $this->barShelfVariants()->count() > 0),
            'in_bar_shelf_as_complex' => $this->when($this->relationLoaded('ingredientParts'), fn () => $this->barHasInShelfAsComplexIngredient()),
            'in_shopping_list' => $this->userHasInShoppingList($request->user()),
            'used_as_substitute_for' => $this->when(
                $this->relationLoaded('cocktailIngredientSubstitutes'),
                fn () => IngredientBasicResource::collection($this->getIngredientsUsedAsSubstituteFor())
            ),
            'can_be_substituted_with' => $this->when(
                $this->relationLoaded('cocktailIngredientSubstitutes'),
                fn () => IngredientBasicResource::collection($this->getCanBeSubstitutedWithIngredients())
            ),
            'ingredient_parts' => $this->when(
                $this->relationLoaded('ingredientParts'),
                fn () => IngredientPartResource::collection($this->ingredientParts)
            ),
            'prices' => $this->when($this->relationLoaded('prices'), fn () => IngredientPriceResource::collection($this->prices)),
            'calculator_id' => $this->calculator_id,
            'sugar_g_per_ml' => $this->sugar_g_per_ml,
            'acidity' => $this->acidity,
            'distillery' => $this->distillery,
            'units' => $this->units,
            'rating' => $this->getRatingSummary($request->user()?->getBarMembership((int) $this->bar_id)?->id),
            'taste_descriptors' => TasteDescriptorResource::collection($this->whenLoaded('tasteDescriptors')),
        ];
    }
}
