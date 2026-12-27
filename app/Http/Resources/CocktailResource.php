<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Kami\Cocktail\Knowledge\PreparationStep;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\OpenAPI\Schemas\DifficultyProfile;
use Kami\Cocktail\OpenAPI\Schemas\CocktailTranslation;
use Kami\Cocktail\Services\CocktailCalculationService;
use Kami\Cocktail\Services\BarCocktailInventoryService;

/**
 * @mixin \Kami\Cocktail\Models\Cocktail
 */
#[OAT\Schema(
    schema: 'Cocktail',
    description: 'Cocktail resource',
    properties: [
        new OAT\Property(property: 'catalog_id', type: ['string', 'null'], description: 'Stable upstream identifier within the bar'),
        new OAT\Property(property: 'zh', type: CocktailTranslation::class, nullable: true),
        new OAT\Property(property: 'difficulty', type: 'integer', enum: [1, 2, 3]),
        new OAT\Property(property: 'techniques', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'bases', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'flavors', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'tools', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'simulation', type: 'string', enum: ['guided', 'assisted', 'manual']),
        new OAT\Property(property: 'difficulty_profile', type: DifficultyProfile::class),
        new OAT\Property(property: 'steps', type: 'array', items: new OAT\Items(ref: PreparationStep::class)),
        new OAT\Property(property: 'practice_water_ml', type: ['number', 'null'], minimum: 0, maximum: 100000, description: 'Practice-only estimate in ml, independent of the bar method dilution. Invalidated by ingredient or method changes.'),
        new OAT\Property(property: 'steps_manual', type: 'boolean'),
        new OAT\Property(property: 'steps_stale', type: 'boolean'),
        new OAT\Property(property: 'simulation_notes', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'id', type: 'integer', example: 1, description: 'Cocktail ID'),
        new OAT\Property(property: 'name', type: 'string', example: 'Cocktail name', description: 'Cocktail name'),
        new OAT\Property(property: 'slug', type: 'string', example: 'cocktail-name-1', description: 'Cocktail slug'),
        new OAT\Property(property: 'instructions', type: 'string', example: 'Step by step instructions', description: 'Cocktail instructions'),
        new OAT\Property(property: 'garnish', type: 'string', example: 'Garnish', description: 'Cocktail garnish', nullable: true),
        new OAT\Property(property: 'description', type: 'string', example: 'Cocktail description', description: 'Cocktail description', nullable: true),
        new OAT\Property(property: 'source', type: 'string', example: 'Source of the recipe', description: 'Cocktail source', nullable: true),
        new OAT\Property(property: 'public_id', type: 'string', example: 'public-id-1', description: 'Public ID of the cocktail', nullable: true),
        new OAT\Property(property: 'public_at', type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Public date of the cocktail', nullable: true),
        new OAT\Property(property: 'images', type: 'array', items: new OAT\Items(type: ImageResource::class), description: 'Cocktail images'),
        new OAT\Property(property: 'tags', type: 'array', items: new OAT\Items(type: 'object', properties: [
            new OAT\Property(property: 'id', type: 'integer', example: 1, description: 'Tag ID'),
            new OAT\Property(property: 'name', type: 'string', example: 'Tag name', description: 'Tag name'),
        ], required: ['id', 'name']), description: 'Cocktail tags'),
        new OAT\Property(property: 'rating', type: 'object', required: ['user', 'average', 'total_votes'], properties: [
            new OAT\Property(type: 'number', property: 'user', example: 1, nullable: true, description: 'Current user\'s rating on a 0.5 step'),
            new OAT\Property(type: 'number', property: 'average', example: 4, description: 'Average rating rounded to the nearest 0.5'),
            new OAT\Property(type: 'integer', property: 'total_votes', example: 12),
        ]),
        new OAT\Property(property: 'glass', type: GlassResource::class, description: 'Cocktail glass', nullable: true),
        new OAT\Property(property: 'utensils', type: 'array', items: new OAT\Items(type: UtensilResource::class), description: 'Cocktail utensils'),
        new OAT\Property(property: 'ingredients', type: 'array', items: new OAT\Items(type: CocktailIngredientResource::class), description: 'Cocktail ingredients'),
        new OAT\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Creation date of the cocktail'),
        new OAT\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2023-10-01T12:00:00Z', description: 'Last update date of the cocktail', nullable: true),
        new OAT\Property(property: 'method', type: CocktailMethodResource::class, description: 'Cocktail method', nullable: true),
        new OAT\Property(property: 'abv', type: 'number', format: 'float', example: 0.5, description: 'Alcohol by volume (ABV) percentage', nullable: true),
        new OAT\Property(property: 'volume_ml', type: 'number', format: 'float', example: 200, description: 'Persisted cocktail volume in milliliters, calculated from the ingredients and the method dilution'),
        new OAT\Property(property: 'alcohol_units', type: 'number', format: 'float', example: 1.5, description: 'Alcohol content expressed in the bar\'s standard-drink convention: US standard drinks (14 g of pure alcohol) for `us` bars or UK units (8 g) for `uk` bars. Derived from the persisted ABV and volume'),
        new OAT\Property(property: 'calories', type: 'integer', example: 150, description: 'Persisted calorie content of the cocktail, counting alcohol calories only'),
        new OAT\Property(property: 'created_user', type: UserBasicResource::class, description: 'User who created the cocktail'),
        new OAT\Property(property: 'updated_user', type: UserBasicResource::class, description: 'User who last updated the cocktail', nullable: true),
        new OAT\Property(property: 'in_bar_shelf', type: 'boolean', example: true, description: 'Is the cocktail in the bar\'s shelf'),
        new OAT\Property(property: 'is_favorited', type: 'boolean', example: true, description: 'Is the cocktail favorited by the user'),
        new OAT\Property(property: 'access', type: 'object', description: 'User access to the cocktail', properties: [
            new OAT\Property(property: 'can_edit', type: 'boolean', example: true, description: 'Can the user edit the cocktail'),
            new OAT\Property(property: 'can_delete', type: 'boolean', example: true, description: 'Can the user delete the cocktail'),
            new OAT\Property(property: 'can_rate', type: 'boolean', example: true, description: 'Can the user rate the cocktail'),
            new OAT\Property(property: 'can_add_note', type: 'boolean', example: true, description: 'Can the user add a note to the cocktail'),
        ], required: [
            'can_edit',
            'can_delete',
            'can_rate',
            'can_add_note',
        ]),
        new OAT\Property(property: 'parent_cocktail', type: CocktailBasicResource::class, description: 'If this cocktail is a variety of existing cocktail, this will reference the original cocktail', nullable: true),
        new OAT\Property(property: 'varieties', type: 'array', items: new OAT\Items(type: CocktailBasicResource::class), description: 'List of varieties of this cocktail'),
        new OAT\Property(property: 'year', type: 'number', example: 2023, description: 'Cocktail recipe year', nullable: true),
        new OAT\Property(property: 'author', type: 'string', example: 'Jerry Thomas', description: 'Historical author of the cocktail recipe', nullable: true),
        new OAT\Property(property: 'origin_bar', type: 'string', example: 'American Bar, London', description: 'Historical bar or venue where the cocktail was originally created', nullable: true),
    ],
    required: [
        'id',
        'name',
        'slug',
        'catalog_id',
        'zh',
        'difficulty',
        'techniques',
        'bases',
        'flavors',
        'tools',
        'simulation',
        'difficulty_profile',
        'steps',
        'practice_water_ml',
        'steps_manual',
        'steps_stale',
        'simulation_notes',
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
        $preparation = $this->preparation;
        $zh = $this->zh;
        if (isset($zh['ingredient_notes'])) {
            $zh['ingredient_notes'] = (object) $zh['ingredient_notes'];
        }

        return [
            'catalog_id' => $this->catalog_id,
            'zh' => $zh,
            'difficulty' => $this->difficulty,
            'techniques' => $preparation['techniques'] ?? [],
            'bases' => $preparation['bases'] ?? [],
            'flavors' => $preparation['flavors'] ?? [],
            'tools' => $preparation['tools'] ?? [],
            'simulation' => $preparation['simulation'] ?? 'manual',
            'difficulty_profile' => $preparation['difficulty_profile'] ?? null,
            'steps' => $preparation['steps'] ?? [],
            'practice_water_ml' => $this->knowledge_overrides['practice_water_ml'] ?? null,
            'steps_manual' => $preparation['steps_manual'] ?? false,
            'steps_stale' => $preparation['steps_stale'] ?? false,
            'simulation_notes' => $preparation['simulation_notes'] ?? [],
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
