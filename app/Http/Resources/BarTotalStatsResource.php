<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

#[OA\Schema(
    schema: 'BarTotalStatsResource',
    description: 'Resource representing total stats for a bar',
    properties: [
        'total_cocktails' => new OA\Schema(type: 'integer', example: 1),
        'total_ingredients' => new OA\Schema(type: 'integer', example: 1),
        'total_favorited_cocktails' => new OA\Schema(type: 'integer', example: 1),
        'total_shelf_cocktails' => new OA\Schema(type: 'integer', example: 1),
        'total_bar_shelf_ingredients' => new OA\Schema(type: 'integer', example: 1),
        'total_bar_shelf_cocktails' => new OA\Schema(type: 'integer', example: 1),
        'total_collections' => new OA\Schema(type: 'integer', example: 1),
        'total_bar_members' => new OA\Schema(type: 'integer', example: 1),
    ],
    required: ['total_cocktails', 'total_ingredients', 'total_favorited_cocktails', 'total_shelf_cocktails', 'total_bar_shelf_ingredients', 'total_bar_shelf_cocktails', 'total_bar_members', 'total_collections']
)]
class BarTotalStatsResource extends JsonResource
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
