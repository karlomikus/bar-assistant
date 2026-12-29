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
        new OA\Property(property: 'price', schema: new OA\Schema(type: 'number', example: 13.39, description: 'Price in major units (e.g., euros)')),
        new OA\Property(property: 'price_minor', schema: new OA\Schema(type: 'integer', example: 1339, description: 'Price in minor units (e.g., cents)')),
        new OA\Property(property: 'formatted_price', schema: new OA\Schema(type: 'string', example: 'EUR 13.39', description: 'Pretty formatted price string')),
        new OA\Property(property: 'currency', schema: new OA\Schema(type: 'string', example: 'EUR', description: 'Currency code in ISO 4217 format')),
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
