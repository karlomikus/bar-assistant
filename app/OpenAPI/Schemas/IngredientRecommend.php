<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    description: 'Ingredient recommendation with number of potential cocktails',
    required: ['id', 'slug', 'name', 'name_zh', 'potential_cocktails'],
    properties: [
        new OAT\Property(property: 'id', type: 'integer'),
        new OAT\Property(property: 'slug', type: 'string'),
        new OAT\Property(property: 'name', type: 'string'),
        new OAT\Property(property: 'name_zh', type: ['string', 'null']),
        new OAT\Property(property: 'potential_cocktails', type: 'integer', example: 10),
    ],
)]
class IngredientRecommend
{
}
