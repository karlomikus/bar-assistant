<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\OpenAPI\Schemas\CocktailTranslation;

/**
 * @mixin \Kami\Cocktail\Models\Cocktail
 */
#[OAT\Schema(
    schema: 'CocktailBasic',
    description: 'Minimal cocktail information',
    properties: [
        new OAT\Property(property: 'catalog_id', type: ['string', 'null'], description: 'Stable upstream identifier within the bar'),
        new OAT\Property(property: 'zh', type: CocktailTranslation::class, nullable: true),
        new OAT\Property(property: 'difficulty', type: 'integer', enum: [1, 2, 3]),
        new OAT\Property(property: 'techniques', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'bases', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'flavors', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'tools', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'simulation', type: 'string', enum: ['guided', 'assisted', 'manual']),
        new OAT\Property(property: 'id', type: 'integer', example: 1, description: 'The ID of the cocktail'),
        new OAT\Property(property: 'slug', type: 'string', example: 'old-fashioned-1', description: 'The slug of the cocktail'),
        new OAT\Property(property: 'name', type: 'string', example: 'Old fashioned', description: 'The name of the cocktail'),
        new OAT\Property(property: 'short_ingredients', type: 'array', items: new OAT\Items(type: 'string', example: 'Vodka'), description: 'List of short ingredient names'),
        new OAT\Property(property: 'short_ingredients_zh', type: 'array', items: new OAT\Items(type: 'string', example: '伏特加'), description: 'Chinese ingredient names in recipe order, retaining untranslated original names'),
        new OAT\Property(property: 'image', type: ImageResource::class),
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
        $preparation = $this->preparation;

        return [
            'catalog_id' => $this->catalog_id,
            'zh' => $this->getChineseSummary(),
            'difficulty' => $this->difficulty,
            'techniques' => $preparation['techniques'] ?? [],
            'bases' => $preparation['bases'] ?? [],
            'flavors' => $preparation['flavors'] ?? [],
            'tools' => $preparation['tools'] ?? [],
            'simulation' => $preparation['simulation'] ?? 'manual',
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'short_ingredients' => $this->getIngredientNames(),
            'short_ingredients_zh' => $this->getChineseIngredientNames(),
            'image' => $this->when($this->relationLoaded('images'), fn () => new ImageResource($this->getMainImage())),
        ];
    }
}
