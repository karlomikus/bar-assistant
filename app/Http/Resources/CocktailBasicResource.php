<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Cocktail
 */
#[OA\Schema(
    schema: 'CocktailBasic',
    description: 'Minimal cocktail information',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the cocktail')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'old-fashioned-1', description: 'The slug of the cocktail')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Old fashioned', description: 'The name of the cocktail')),
        new OA\Property(property: 'short_ingredients', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string', example: 'Vodka'), description: 'List of short ingredient names')),
        new OA\Property(property: 'image', schema: new OA\Schema(ref: ImageResource::class)),
    ],
    required: ['id', 'slug', 'name']
)]
class CocktailBasicResource extends JsonResource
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
            'short_ingredients' => $this->getIngredientNames(),
            'image' => $this->when($this->relationLoaded('images'), fn () => new ImageResource($this->getMainImage())),
        ];
    }
}
