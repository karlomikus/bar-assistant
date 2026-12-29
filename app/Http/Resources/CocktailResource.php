<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Services\CocktailCalculationService;
use Kami\Cocktail\Services\BarCocktailInventoryService;

/**
 * @mixin \Kami\Cocktail\Models\Cocktail
 */
#[OA\Schema(
    schema: 'Cocktail',
    description: 'Cocktail resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Cocktail ID')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Cocktail name', description: 'Cocktail name')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'cocktail-name-1', description: 'Cocktail slug')),
        new OA\Property(property: 'instructions', schema: new OA\Schema(type: 'string', example: 'Step by step instructions', description: 'Cocktail instructions')),
        new OA\Property(property: 'garnish', schema: new OA\Schema(type: 'string', example: 'Garnish', description: 'Cocktail garnish', nullable: true)),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', example: 'Cocktail description', description: 'Cocktail description', nullable: true)),
        new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', example: 'Source of the recipe', description: 'Cocktail source', nullable: true)),
        new OA\Property(property: 'public_id', schema: new OA\Schema(type: 'string', example: 'public-id-1', description: 'Public ID of the cocktail', nullable: true)),
        new OA\Property(property: 'public_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Public date of the cocktail', nullable: true)),
        new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Cocktail images')),
        new OA\Property(property: 'tags', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Tag ID')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Tag name', description: 'Tag name')),
        ], required: ['id', 'name']), description: 'Cocktail tags')),
        new OA\Property(property: 'rating', schema: new OA\Schema(type: 'object', required: ['user', 'average', 'total_votes'], properties: [
            new OA\Property(property: 'user', schema: new OA\Schema(type: 'number', example: 1, nullable: true, description: 'Current user\'s rating on a 0.5 step')),
            new OA\Property(property: 'average', schema: new OA\Schema(type: 'number', example: 4, description: 'Average rating rounded to the nearest 0.5')),
            new OA\Property(property: 'total_votes', schema: new OA\Schema(type: 'integer', example: 12)),
        ])),
        new OA\Property(property: 'glass', schema: new OA\Schema(ref: GlassResource::class, description: 'Cocktail glass', nullable: true)),
        new OA\Property(property: 'utensils', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: UtensilResource::class), description: 'Cocktail utensils')),
        new OA\Property(property: 'ingredients', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailIngredientResource::class), description: 'Cocktail ingredients')),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Creation date of the cocktail')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Last update date of the cocktail', nullable: true)),
        new OA\Property(property: 'method', schema: new OA\Schema(ref: CocktailMethodResource::class, description: 'Cocktail method', nullable: true)),
        new OA\Property(property: 'abv', schema: new OA\Schema(type: 'number', format: 'float', example: 0.5, description: 'Alcohol by volume (ABV) percentage', nullable: true)),
        new OA\Property(property: 'volume_ml', schema: new OA\Schema(type: 'number', format: 'float', example: 200, description: 'Persisted cocktail volume in milliliters, calculated from the ingredients and the method dilution')),
        new OA\Property(property: 'alcohol_units', schema: new OA\Schema(type: 'number', format: 'float', example: 1.5, description: 'Alcohol content expressed in the bar\'s standard-drink convention: US standard drinks (14 g of pure alcohol) for `us` bars or UK units (8 g) for `uk` bars. Derived from the persisted ABV and volume')),
        new OA\Property(property: 'calories', schema: new OA\Schema(type: 'integer', example: 150, description: 'Persisted calorie content of the cocktail, counting alcohol calories only')),
        new OA\Property(property: 'created_user', schema: new OA\Schema(ref: UserBasicResource::class, description: 'User who created the cocktail')),
        new OA\Property(property: 'updated_user', schema: new OA\Schema(ref: UserBasicResource::class, description: 'User who last updated the cocktail', nullable: true)),
        new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the cocktail in the bar\'s shelf')),
        new OA\Property(property: 'is_favorited', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is the cocktail favorited by the user')),
        new OA\Property(property: 'access', schema: new OA\Schema(type: 'object', description: 'User access to the cocktail', properties: [
            new OA\Property(property: 'can_edit', schema: new OA\Schema(type: 'boolean', example: true, description: 'Can the user edit the cocktail')),
            new OA\Property(property: 'can_delete', schema: new OA\Schema(type: 'boolean', example: true, description: 'Can the user delete the cocktail')),
            new OA\Property(property: 'can_rate', schema: new OA\Schema(type: 'boolean', example: true, description: 'Can the user rate the cocktail')),
            new OA\Property(property: 'can_add_note', schema: new OA\Schema(type: 'boolean', example: true, description: 'Can the user add a note to the cocktail')),
        ], required: [
            'can_edit',
            'can_delete',
            'can_rate',
            'can_add_note',
        ])),
        new OA\Property(property: 'parent_cocktail', schema: new OA\Schema(ref: CocktailBasicResource::class, description: 'If this cocktail is a variety of existing cocktail, this will reference the original cocktail', nullable: true)),
        new OA\Property(property: 'varieties', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailBasicResource::class), description: 'List of varieties of this cocktail')),
        new OA\Property(property: 'year', schema: new OA\Schema(type: 'number', example: 2023, description: 'Cocktail recipe year', nullable: true)),
        new OA\Property(property: 'author', schema: new OA\Schema(type: 'string', example: 'Jerry Thomas', description: 'Historical author of the cocktail recipe', nullable: true)),
        new OA\Property(property: 'origin_bar', schema: new OA\Schema(type: 'string', example: 'American Bar, London', description: 'Historical bar or venue where the cocktail was originally created', nullable: true)),
    ],
    required: [
        'id',
        'name',
        'slug',
        'garnish',
        'description',
        'instructions',
        'source',
        'public_id',
        'public_at',
        'created_at',
        'updated_at',
        'abv',
        'volume_ml',
        'alcohol_units',
        'calories',
    ]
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
        $calculationService = resolve(CocktailCalculationService::class);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'instructions' => $this->instructions,
            'garnish' => $this->garnish,
            'description' => $this->description,
            'source' => $this->source,
            'public_id' => $this->public_id,
            'public_at' => $this->public_at?->toAtomString() ?? null,
            'images' => ImageResource::collection($this->whenLoaded('images')),
            'tags' => TagResource::collection($this->whenLoaded('tags')),
            'rating' => $this->when(
                $this->relationLoaded('ratings'),
                fn () => [
                    'user' => $this->user_rating ?? null,
                    'average' => round(($this->average_rating ?? 0) * 2) / 2,
                    'total_votes' => $this->totalRatedCount(),
                ]
            ),
            'glass' => new GlassResource($this->whenLoaded('glass')),
            'utensils' => UtensilResource::collection($this->whenLoaded('utensils')),
            'ingredients' => CocktailIngredientResource::collection($this->whenLoaded('ingredients')),
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
            'method' => new CocktailMethodResource($this->whenLoaded('method')),
            'abv' => $this->abv,
            'volume_ml' => $this->volume_ml,
            'alcohol_units' => $calculationService->calculateAlcoholUnits($this->resource),
            'calories' => $this->calories,
            'created_user' => new UserBasicResource($this->whenLoaded('createdUser')),
            'updated_user' => new UserBasicResource($this->whenLoaded('updatedUser')),
            'in_bar_shelf' => resolve(BarCocktailInventoryService::class)->isCocktailInStock($this->resource),
            'is_favorited' => $this->is_favorited_by_member ?? false,
            'access' => [
                'can_edit' => $request->user()->can('edit', $this->resource),
                'can_delete' => $request->user()->can('delete', $this->resource),
                'can_rate' => $request->user()->can('rate', $this->resource),
                'can_add_note' => $request->user()->can('addNote', $this->resource),
            ],
            'parent_cocktail' => $this->whenLoaded('parentCocktail', fn () => new CocktailBasicResource($this->parentCocktail)),
            'varieties' => CocktailBasicResource::collection($this->whenLoaded('cocktailVarieties')),
            'year' => $this->year,
            'author' => $this->author,
            'origin_bar' => $this->origin_bar,
        ];
    }
}
