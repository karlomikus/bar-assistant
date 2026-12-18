<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailWorkshopIngredient
 */
#[OAT\Schema(
    schema: 'CocktailWorkshopIngredient',
    description: 'Cocktail workshop draft ingredient line',
    properties: [
        new OAT\Property(property: 'id', type: 'integer', example: 1),
        new OAT\Property(property: 'ingredient_id', type: 'integer', nullable: true, description: 'Null for unfilled template slots'),
        new OAT\Property(property: 'amount', type: 'number', format: 'float', example: 45.0),
        new OAT\Property(property: 'units', type: 'string', example: 'ml'),
        new OAT\Property(property: 'sort', type: 'integer', example: 1),
        new OAT\Property(property: 'optional', type: 'boolean'),
        new OAT\Property(property: 'note', type: 'string', nullable: true),
        new OAT\Property(property: 'ingredient', type: IngredientBasicResource::class, nullable: true),
    ],
    required: ['id', 'ingredient_id', 'amount', 'units', 'sort', 'optional'],
)]
class CocktailWorkshopIngredientResource extends JsonResource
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
            'ingredient_id' => $this->ingredient_id,
            'amount' => $this->amount,
            'units' => $this->units,
            'sort' => $this->sort,
            'optional' => $this->optional,
            'note' => $this->note,
            'ingredient' => $this->when($this->relationLoaded('ingredient') && $this->ingredient !== null, fn () => new IngredientBasicResource($this->ingredient)),
        ];
    }
}
