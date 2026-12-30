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
        'id' => new OA\Schema(type: 'integer', example: 1, description: 'Cocktail ID'),
        'name' => new OA\Schema(type: 'string', example: 'Cocktail name', description: 'Cocktail name'),
        'slug' => new OA\Schema(type: 'string', example: 'cocktail-name-1', description: 'Cocktail slug'),
        'instructions' => new OA\Schema(type: 'string', example: 'Step by step instructions', description: 'Cocktail instructions'),
        'garnish' => new OA\Schema(type: 'string', example: 'Garnish', description: 'Cocktail garnish', nullable: true),
        'description' => new OA\Schema(type: 'string', example: 'Cocktail description', description: 'Cocktail description', nullable: true),
        'source' => new OA\Schema(type: 'string', example: 'Source of the recipe', description: 'Cocktail source', nullable: true),
        'public_id' => new OA\Schema(type: 'string', example: 'public-id-1', description: 'Public ID of the cocktail', nullable: true),
        'public_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Public date of the cocktail', nullable: true),
        'images' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Cocktail images'),
        'tags' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            'id' => new OA\Schema(type: 'integer', example: 1, description: 'Tag ID'),
            'name' => new OA\Schema(type: 'string', example: 'Tag name', description: 'Tag name'),
        ], required: ['id', 'name']), description: 'Cocktail tags'),
        'rating' => new OA\Schema(type: 'object', required: ['user', 'average', 'total_votes'], properties: [
            'user' => new OA\Schema(type: 'number', example: 1, nullable: true, description: 'Current user\'s rating on a 0.5 step'),
            'average' => new OA\Schema(type: 'number', example: 4, description: 'Average rating rounded to the nearest 0.5'),
            'total_votes' => new OA\Schema(type: 'integer', example: 12),
        ]),
        'glass' => new OA\Schema(ref: GlassResource::class, description: 'Cocktail glass', nullable: true),
        'utensils' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: UtensilResource::class), description: 'Cocktail utensils'),
        'ingredients' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailIngredientResource::class), description: 'Cocktail ingredients'),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Creation date of the cocktail'),
        'updated_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Last update date of the cocktail', nullable: true),
        'method' => new OA\Schema(ref: CocktailMethodResource::class, description: 'Cocktail method', nullable: true),
        'abv' => new OA\Schema(type: 'number', format: 'float', example: 0.5, description: 'Alcohol by volume (ABV) percentage', nullable: true),
        'volume_ml' => new OA\Schema(type: 'number', format: 'float', example: 200, description: 'Persisted cocktail volume in milliliters, calculated from the ingredients and the method dilution'),
        'alcohol_units' => new OA\Schema(type: 'number', format: 'float', example: 1.5, description: 'Alcohol content expressed in the bar\'s standard-drink convention: US standard drinks (14 g of pure alcohol) for `us` bars or UK units (8 g) for `uk` bars. Derived from the persisted ABV and volume'),
        'calories' => new OA\Schema(type: 'integer', example: 150, description: 'Persisted calorie content of the cocktail, counting alcohol calories only'),
        'created_user' => new OA\Schema(ref: UserBasicResource::class, description: 'User who created the cocktail'),
        'updated_user' => new OA\Schema(ref: UserBasicResource::class, description: 'User who last updated the cocktail', nullable: true),
        'in_bar_shelf' => new OA\Schema(type: 'boolean', example: true, description: 'Is the cocktail in the bar\'s shelf'),
        'is_favorited' => new OA\Schema(type: 'boolean', example: true, description: 'Is the cocktail favorited by the user'),
        'access' => new OA\Schema(type: 'object', description: 'User access to the cocktail', properties: [
            'can_edit' => new OA\Schema(type: 'boolean', example: true, description: 'Can the user edit the cocktail'),
            'can_delete' => new OA\Schema(type: 'boolean', example: true, description: 'Can the user delete the cocktail'),
            'can_rate' => new OA\Schema(type: 'boolean', example: true, description: 'Can the user rate the cocktail'),
            'can_add_note' => new OA\Schema(type: 'boolean', example: true, description: 'Can the user add a note to the cocktail'),
        ], required: [
            'can_edit',
            'can_delete',
            'can_rate',
            'can_add_note',
        ]),
        'parent_cocktail' => new OA\Schema(ref: CocktailBasicResource::class, description: 'If this cocktail is a variety of existing cocktail, this will reference the original cocktail', nullable: true),
        'varieties' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailBasicResource::class), description: 'List of varieties of this cocktail'),
        'year' => new OA\Schema(type: 'number', example: 2023, description: 'Cocktail recipe year', nullable: true),
        'author' => new OA\Schema(type: 'string', example: 'Jerry Thomas', description: 'Historical author of the cocktail recipe', nullable: true),
        'origin_bar' => new OA\Schema(type: 'string', example: 'American Bar, London', description: 'Historical bar or venue where the cocktail was originally created', nullable: true),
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
