<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\PriceCategory
 */
#[OA\Schema(
    schema: 'PriceCategory',
    description: 'Price category',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1),
        'name' => new OA\Schema(type: 'string', example: 'Amazon (DE)'),
        'description' => new OA\Schema(type: 'string', nullable: true, example: 'Current price on amazon.de'),
        'currency' => new OA\Schema(type: 'string', example: 'EUR', format: 'ISO 4217'),
        'currency_symbol' => new OA\Schema(type: 'string', example: '€'),
    ],
    required: ['id', 'name', 'description', 'currency']
)]
class PriceCategoryResource extends JsonResource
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
            'description' => $this->description,
            'currency' => $this->currency,
            'currency_symbol' => '',
        ];
    }
}
