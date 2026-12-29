<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources\Public;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Http\Resources\AmountFormats;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Models\CocktailIngredientSubstitute;
use Kami\Cocktail\Services\BarCocktailInventoryService;

/**
 * @mixin \Kami\Cocktail\Models\Cocktail
 */
#[OA\Schema(
    schema: 'PublicCocktailResource',
    description: 'Public details about a cocktail',
    required: ['slug', 'name', 'instructions', 'garnish', 'description', 'source', 'public_id', 'public_at', 'images', 'tags', 'glass', 'utensils', 'method', 'created_at', 'abv', 'year', 'ingredients'],
    properties: [
       new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'cocktail-name-1', description: 'Unique string that can be used to reference a specific cocktail.')),
       new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Cocktail Name', description: 'Name of the cocktail')),
       new OA\Property(property: 'instructions', schema: new OA\Schema(type: 'string', example: 'Shake well and serve.', description: 'Instructions for preparing the cocktail')),
       new OA\Property(property: 'garnish', schema: new OA\Schema(type: 'string', nullable: true, example: 'Lemon twist', description: 'Garnish for the cocktail')),
       new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'A refreshing cocktail with a twist.', description: 'Description of the cocktail')),
       new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', nullable: true, example: 'https://example.com/cocktail-recipe', description: 'Source of the cocktail recipe')),
       new OA\Property(property: 'public_id', schema: new OA\Schema(type: 'string', example: '12345', description: 'Public identifier (ULID) for the cocktail')),
       new OA\Property(property: 'public_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true, example: '2023-10-01T12:00:00Z', description: 'Date and time when the cocktail was made public')),
       new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Images associated with the cocktail')),
       new OA\Property(property: 'tags', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), description: 'Tags associated with the cocktail')),
       new OA\Property(property: 'glass', schema: new OA\Schema(type: 'string', nullable: true, example: 'Highball glass', description: 'Type of glass used for the cocktail')),
       new OA\Property(property: 'utensils', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), description: 'Utensils used for preparing the cocktail')),
       new OA\Property(property: 'method', schema: new OA\Schema(type: 'string', nullable: true, example: 'Shaken', description: 'Method of preparation for the cocktail')),
       new OA\Property(property: 'method_dilution_percentage', schema: new OA\Schema(type: 'number', nullable: true, example: 12, description: 'Dilution percentage associated with the preparation method')),
       new OA\Property(property: 'volume_ml', schema: new OA\Schema(type: 'number', nullable: true, example: 120, description: 'Total volume of the cocktail in milliliters')),
       new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Date and time when the cocktail was created')),
       new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: true, description: 'Indicates if the cocktail can be made in the current bar')),
       new OA\Property(property: 'abv', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: 0.15, description: 'Alcohol by volume percentage of the cocktail')),
       new OA\Property(property: 'year', schema: new OA\Schema(type: 'integer', nullable: true, example: 2023, description: 'Year the cocktail was created or published')),
       new OA\Property(property: 'author', schema: new OA\Schema(type: 'string', nullable: true, example: 'Jerry Thomas', description: 'Historical author of the cocktail recipe')),
       new OA\Property(
           property: 'ingredients',
           schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(
               type: 'object',
               required: ['name', 'amount', 'amount_max', 'units', 'units_formatted', 'optional', 'note', 'substitutes'],
               properties: [
                   new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Gin', description: 'Name of the ingredient')),
                   new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', format: 'float', example: 50, description: 'Amount of the ingredient in the cocktail')),
                   new OA\Property(property: 'amount_max', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: null, description: 'Maximum amount of the ingredient that can be used')),
                   new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', description: 'Units of measurement for the ingredient amount')),
                   new OA\Property(property: 'units_formatted', schema: new OA\Schema(ref: AmountFormats::class, description: 'Formatted units for the ingredient amount')),
                   new OA\Property(property: 'optional', schema: new OA\Schema(type: 'boolean', example: false, description: 'Indicates if the ingredient is optional')),
                   new OA\Property(property: 'note', schema: new OA\Schema(type: 'string', nullable: true, example: 'Use fresh gin for best results.', description: 'Additional notes about the ingredient')),
                   new OA\Property(
                       property: 'substitutes',
                       schema: new OA\Schema(type: 'array', description: 'List of substitute ingredients that can be used in place of this ingredient', items: new OA\Schema\Items(
                           type: 'object',
                           required: ['name', 'amount', 'amount_max', 'units'],
                           properties: [
                               new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Vodka', description: 'Name of the substitute ingredient')),
                               new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', format: 'float', example: 50, description: 'Amount of the substitute ingredient')),
                               new OA\Property(property: 'amount_max', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: null, description: 'Maximum amount of the substitute ingredient that can be used')),
                               new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', description: 'Units of measurement for the substitute ingredient amount')),
                           ]
                       )),
                   ),
               ]
           ), description: 'List of ingredients required to make the cocktail')
       ),
    ],
)]
class CocktailResource extends JsonResource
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
            'slug' => $this->slug,
            'name' => $this->name,
            'instructions' => $this->instructions,
            'garnish' => $this->garnish,
            'description' => $this->description,
            'source' => $this->source,
            'public_id' => $this->public_id,
            'public_at' => $this->public_at?->toAtomString() ?? null,
            'images' => ImageResource::collection($this->images),
            'tags' => $this->when(
                $this->relationLoaded('tags'),
                fn () => $this->tags->map(fn ($tag) => $tag->name)
            ),
            'glass' => $this->glass->name ?? null,
            'utensils' => $this->utensils->pluck('name'),
            'method' => $this->method->name ?? null,
            'method_dilution_percentage' => $this->method->dilution_percentage ?? null,
            'volume_ml' => $this->volume_ml,
            'created_at' => $this->created_at->toAtomString(),
            'in_bar_shelf' => resolve(BarCocktailInventoryService::class)->isCocktailInStock($this->resource),
            'abv' => $this->abv,
            'year' => $this->year,
            'author' => $this->author,
            'ingredients' => $this->ingredients->map(fn (CocktailIngredient $cocktailIngredient) => [
                'name' => $cocktailIngredient->ingredient->name,
                'amount' => $cocktailIngredient->amount,
                'amount_max' => $cocktailIngredient->amount_max,
                'units' => $cocktailIngredient->units,
                'units_formatted' => new AmountFormats($cocktailIngredient),
                'optional' => (bool) $cocktailIngredient->optional,
                'note' => $cocktailIngredient->note,
                'substitutes' => $cocktailIngredient->substitutes->map(fn (CocktailIngredientSubstitute $substitute) => [
                    'name' => $substitute->ingredient->name,
                    'amount' => $substitute->amount,
                    'amount_max' => $substitute->amount_max,
                    'units' => $substitute->units,
                ])->toArray(),
            ]),
        ];
    }
}
