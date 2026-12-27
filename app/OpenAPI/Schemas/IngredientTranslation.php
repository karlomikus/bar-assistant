<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    schema: 'IngredientTranslation',
    description: 'Simplified Chinese text and illustrative properties. Estimated colors are not ingredient measurements.',
    properties: [
        new OAT\Property(property: 'name', type: 'string'),
        new OAT\Property(property: 'aliases', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'naming', type: 'string', enum: ['common', 'editorial', 'retained']),
        new OAT\Property(property: 'description', type: 'string'),
        new OAT\Property(property: 'category', type: 'string'),
        new OAT\Property(property: 'uses', type: 'string'),
        new OAT\Property(property: 'storage', type: 'string'),
        new OAT\Property(property: 'flavor', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'estimated_color', type: ['string', 'null']),
        new OAT\Property(property: 'strength_unverified', type: 'boolean'),
        new OAT\Property(property: 'vessel', type: 'string', enum: ['spirit', 'liqueur', 'bitters', 'juice', 'syrup', 'soda', 'wine', 'solid', 'other']),
    ],
)]
final class IngredientTranslation
{
}
