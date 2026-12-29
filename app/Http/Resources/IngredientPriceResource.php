<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\ValueObjects\Price;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\IngredientPrice
 */
#[OA\Schema(
    schema: 'IngredientPrice',
    description: 'Ingredient price',
    properties: [
        new OA\Property(property: 'price_category', schema: new OA\Schema(ref: PriceCategoryResource::class)),
        new OA\Property(property: 'price', schema: new OA\Schema(ref: PriceResource::class)),
        new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', example: 30.0)),
        new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Updated price')),
        new OA\Property(property: 'created_at', schema: new OA\Schema(format: 'date-time', type: 'string')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(format: 'date-time', type: 'string', nullable: true)),
    ],
    required: ['price_category', 'price', 'amount', 'units', 'description', 'created_at', 'updated_at']
)]
class IngredientPriceResource extends JsonResource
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
            'price_category' => new PriceCategoryResource($this->priceCategory),
            'price' => new PriceResource(Price::fromMoney($this->getMoney())),
            'units' => $this->units,
            'amount' => $this->amount,
            'description' => $this->description,
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];
    }
}
