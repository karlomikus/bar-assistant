<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

#[OA\Schema(
    schema: 'BarTopStatsResource',
    description: 'Resource representing total stats for a bar',
    properties: [
        new OA\Property(property: 'top_bar_cocktails', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['id', 'slug', 'name', 'avg_rating', 'votes'], properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'gin')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Gin')),
            new OA\Property(property: 'avg_rating', schema: new OA\Schema(type: 'number', example: 1)),
            new OA\Property(property: 'votes', schema: new OA\Schema(type: 'integer', example: 1)),
        ]))),
        new OA\Property(property: 'top_member_ingredients', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['id', 'slug', 'name', 'cocktails_count'], properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'old-fashioned')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Old Fashioned')),
            new OA\Property(property: 'cocktails_count', schema: new OA\Schema(type: 'integer', example: 3)),
        ])))
    ],
    required: ['top_bar_cocktails', 'top_member_ingredients']
)]
class BarTopStatsResource extends JsonResource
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
