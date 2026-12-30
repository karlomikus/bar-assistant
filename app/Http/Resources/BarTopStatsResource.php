<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

#[OA\Schema(
    schema: 'BarTopStatsResource',
    description: 'Resource representing total stats for a bar',
    properties: [
        'top_bar_cocktails' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['id', 'slug', 'name', 'avg_rating', 'votes'], properties: [
            'id' => new OA\Schema(type: 'integer', example: 1),
            'slug' => new OA\Schema(type: 'string', example: 'gin'),
            'name' => new OA\Schema(type: 'string', example: 'Gin'),
            'avg_rating' => new OA\Schema(type: 'number', example: 1),
            'votes' => new OA\Schema(type: 'integer', example: 1),
        ])),
        'top_member_ingredients' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['id', 'slug', 'name', 'cocktails_count'], properties: [
            'id' => new OA\Schema(type: 'integer', example: 1),
            'slug' => new OA\Schema(type: 'string', example: 'old-fashioned'),
            'name' => new OA\Schema(type: 'string', example: 'Old Fashioned'),
            'cocktails_count' => new OA\Schema(type: 'integer', example: 3),
        ]))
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
