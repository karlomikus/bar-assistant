<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Http\Resources\IngredientBasicResource;

#[OA\Schema(description: 'Ingredient recommendation with number of potential cocktails')]
class IngredientRecommend extends IngredientBasicResource
{
    #[OA\Property(property: 'potential_cocktails', schema: new OA\Schema(example: 10))]
    public int $potentialCocktails;
}
