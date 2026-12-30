<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

#[OA\Schema(
    schema: 'BarIngredientDistributionResource',
    description: 'Resource representing total stats for a bar',
    properties: [
        'main_category_ingredient_distribution' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['id', 'slug', 'name', 'ingredients_count'], properties: [
            'id' => new OA\Schema(type: 'integer', example: 1),
            'slug' => new OA\Schema(type: 'string', example: 'spirits'),
            'name' => new OA\Schema(type: 'string', example: 'Spirits'),
            'ingredients_count' => new OA\Schema(type: 'integer', example: 12),
        ])),
    ],
    required: ['main_category_ingredient_distribution']
)]
class BarIngredientDistributionResource extends JsonResource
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
        return $this->resource;
    }
}
