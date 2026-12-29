<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Brick\Math\RoundingMode;
use Brick\Money\Context\DefaultContext;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Models\ValueObjects\Price;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailPrice
 */
#[OA\Schema(
    schema: 'CocktailPrice',
    description: 'Cocktail price resource',
    properties: [
        new OA\Property(property: 'missing_prices_count', schema: new OA\Schema(type: 'integer', example: 2, description: 'Number of ingredients that are missing defined prices in this category')),
        new OA\Property(property: 'price_category', schema: new OA\Schema(ref: PriceCategoryResource::class)),
        new OA\Property(property: 'total_price', schema: new OA\Schema(ref: PriceResource::class, description: 'Total cocktail price, sum of `price_per_pour` amounts')),
        new OA\Property(property: 'prices_per_ingredient', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['ingredient', 'price_per_unit', 'price_per_use', 'units'], properties: [
            new OA\Property(property: 'ingredient', schema: new OA\Schema(ref: IngredientBasicResource::class)),
            new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', description: 'Units used for price calculation')),
            new OA\Property(property: 'price_per_unit', schema: new OA\Schema(ref: PriceResource::class, description: 'Price per 1 unit of ingredient amount')),
            new OA\Property(property: 'price_per_use', schema: new OA\Schema(ref: PriceResource::class, description: 'Price per cocktail ingredient part')),
        ]), description: 'Prices per each ingredient.')),
    ],
    required: ['missing_prices_count', 'price_category', 'total_price', 'prices_per_ingredient']
)]
class CocktailPriceResource extends JsonResource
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
        $prices = $this->cocktail->ingredients->map(function (CocktailIngredient $cocktailIngredient) {
            $minIngredientPrice = $cocktailIngredient->getMinConvertedPriceInCategory($this->priceCategory);
            if ($minIngredientPrice === null) {
                return null;
            }

            return [
                'units' => $minIngredientPrice->getAmount()->units,
                'ingredient' => new IngredientBasicResource($cocktailIngredient->ingredient),
                'price_per_unit' => new PriceResource(Price::fromMoney($minIngredientPrice->getPricePerUnit($cocktailIngredient->units)->toContext(new DefaultContext(), RoundingMode::Down))),
                'price_per_use' => new PriceResource(Price::fromMoney($cocktailIngredient->getConvertedPricePerUse($this->priceCategory)->toContext(new DefaultContext(), RoundingMode::Down))),
            ];
        })->filter()->values();

        return [
            'missing_prices_count' => $this->cocktail->ingredients->count() - $prices->count(),
            'price_category' => new PriceCategoryResource($this->priceCategory),
            'total_price' => new PriceResource(Price::fromMoney($this->getTotalPrice())),
            'prices_per_ingredient' => $prices,
        ];
    }
}
