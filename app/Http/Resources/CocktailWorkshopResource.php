<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailWorkshop
 */
#[OAT\Schema(
    schema: 'CocktailWorkshop',
    description: 'Cocktail workshop draft resource',
    properties: [
        new OAT\Property(property: 'id', type: 'integer', example: 1),
        new OAT\Property(property: 'name', type: 'string', example: 'My Negroni Riff'),
        new OAT\Property(property: 'notes', type: 'string', nullable: true),
        new OAT\Property(property: 'cocktail_method_id', type: 'integer', nullable: true),
        new OAT\Property(property: 'glass_id', type: 'integer', nullable: true),
        new OAT\Property(property: 'parent_cocktail_id', type: 'integer', nullable: true),
        new OAT\Property(property: 'promoted_cocktail_id', type: 'integer', nullable: true, description: 'Set once the draft has been saved as a real cocktail'),
        new OAT\Property(property: 'template_key', type: 'string', nullable: true),
        new OAT\Property(property: 'method', type: CocktailMethodResource::class, nullable: true),
        new OAT\Property(property: 'glass', type: GlassResource::class, nullable: true),
        new OAT\Property(property: 'parent_cocktail', type: CocktailBasicResource::class, nullable: true),
        new OAT\Property(property: 'promoted_cocktail', type: CocktailBasicResource::class, nullable: true),
        new OAT\Property(property: 'ingredients', type: 'array', items: new OAT\Items(type: CocktailWorkshopIngredientResource::class)),
        new OAT\Property(property: 'iterations', type: 'array', items: new OAT\Items(type: CocktailWorkshopIterationResource::class)),
        new OAT\Property(property: 'iterations_count', type: 'integer', example: 3),
        new OAT\Property(property: 'access', type: 'object', properties: [
            new OAT\Property(property: 'can_edit', type: 'boolean'),
            new OAT\Property(property: 'can_delete', type: 'boolean'),
        ]),
        new OAT\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OAT\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    required: ['id', 'name', 'ingredients', 'iterations_count', 'created_at', 'updated_at'],
)]
class CocktailWorkshopResource extends JsonResource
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
            'name' => $this->name,
            'notes' => $this->notes,
            'cocktail_method_id' => $this->cocktail_method_id,
            'glass_id' => $this->glass_id,
            'parent_cocktail_id' => $this->parent_cocktail_id,
            'promoted_cocktail_id' => $this->promoted_cocktail_id,
            'template_key' => $this->template_key,
            'method' => new CocktailMethodResource($this->whenLoaded('method')),
            'glass' => new GlassResource($this->whenLoaded('glass')),
            'parent_cocktail' => $this->when($this->relationLoaded('parentCocktail') && $this->parentCocktail !== null, fn () => new CocktailBasicResource($this->parentCocktail)),
            'promoted_cocktail' => $this->when($this->relationLoaded('promotedCocktail') && $this->promotedCocktail !== null, fn () => new CocktailBasicResource($this->promotedCocktail)),
            'ingredients' => CocktailWorkshopIngredientResource::collection($this->whenLoaded('ingredients')),
            'iterations' => CocktailWorkshopIterationResource::collection($this->whenLoaded('iterations')),
            'iterations_count' => $this->whenCounted('iterations'),
            'access' => [
                'can_edit' => $request->user()->can('edit', $this->resource),
                'can_delete' => $request->user()->can('delete', $this->resource),
            ],
            'created_at' => $this->created_at?->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];
    }
}
