<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\ValueObjects\Price
 */
#[OA\Schema(
    schema: 'Price',
    description: 'Schema representing a price',
    properties: [
        'price' => new OA\Schema(type: 'number', example: 13.39, description: 'Price in major units (e.g., euros)'),
        'price_minor' => new OA\Schema(type: 'integer', example: 1339, description: 'Price in minor units (e.g., cents)'),
        'formatted_price' => new OA\Schema(type: 'string', example: 'EUR 13.39', description: 'Pretty formatted price string'),
        'currency' => new OA\Schema(type: 'string', example: 'EUR', description: 'Currency code in ISO 4217 format'),
    ],
    required: ['price', 'price_minor', 'formatted_price', 'currency']
)]
class PriceResource extends JsonResource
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
            'price' => $this->getPriceAsFloat(),
            'price_minor' => $this->getPriceAsMinor(),
            'formatted_price' => $this->getFormattedPrice(),
            'currency' => $this->getCurrency(),
        ];
    }
}
