<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use JsonSerializable;
use OpenApi\Spec as OA;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Models\ValueObjects\UnitValueObject;
use Kami\Cocktail\Models\ValueObjects\CocktailIngredientFormatter;

#[OA\Schema(
    schema: 'AmountFormats',
    description: 'Represents the amount of cocktail ingredient in different formats',
    properties: [
        'ml' => new OA\Schema(type: 'object', required: ['amount', 'amount_max', 'units', 'full_text'], properties: [
            'amount' => new OA\Schema(type: 'number', format: 'float', example: 30),
            'amount_max' => new OA\Schema(type: 'number', format: 'float', example: 60),
            'units' => new OA\Schema(type: 'string', example: 'ml'),
            'full_text' => new OA\Schema(type: 'string', example: '30-60 ml'),
        ]),
        'oz' => new OA\Schema(type: 'object', required: ['amount', 'amount_max', 'units', 'full_text'], properties: [
            'amount' => new OA\Schema(type: 'number', format: 'float', example: 1),
            'amount_max' => new OA\Schema(type: 'number', format: 'float', example: 2),
            'units' => new OA\Schema(type: 'string', example: 'oz'),
            'full_text' => new OA\Schema(type: 'string', example: '1-2 oz'),
        ]),
        'cl' => new OA\Schema(type: 'object', required: ['amount', 'amount_max', 'units', 'full_text'], properties: [
            'amount' => new OA\Schema(type: 'number', format: 'float', example: 3),
            'amount_max' => new OA\Schema(type: 'number', format: 'float', example: 6),
            'units' => new OA\Schema(type: 'string', example: 'cl'),
            'full_text' => new OA\Schema(type: 'string', example: '3-6 cl'),
        ]),
    ],
    required: ['ml', 'oz', 'cl']
)]
final readonly class AmountFormats implements JsonSerializable
{
    public function __construct(private CocktailIngredient $cocktailIngredient)
    {
    }

    public function jsonSerialize(): mixed
    {
        $unitsToConvertTo = UnitValueObject::CONVERTABLE_UNITS;
        $formats = [];

        foreach ($unitsToConvertTo as $unitTo) {
            $convertedAmount = $this->cocktailIngredient->getAmount()->convertTo(new UnitValueObject($unitTo));

            $formats[$unitTo] = [
                'amount' => $convertedAmount->amountMin,
                'amount_max' => $convertedAmount->amountMax,
                'units' => $convertedAmount->units->value,
                'full_text' => new CocktailIngredientFormatter($convertedAmount, $this->cocktailIngredient->ingredient->name, $this->cocktailIngredient->optional)->format(),
            ];
        }

        return $formats;
    }
}
