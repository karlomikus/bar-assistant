<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    schema: 'CocktailTranslation',
    description: 'Simplified Chinese text. Missing fields use the bar’s original text.',
    properties: [
        new OAT\Property(property: 'name', type: 'string'),
        new OAT\Property(property: 'aliases', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'naming', type: 'string', enum: ['common', 'editorial', 'retained']),
        new OAT\Property(property: 'description', type: 'string'),
        new OAT\Property(property: 'instructions', type: 'string'),
        new OAT\Property(property: 'garnish', type: ['string', 'null']),
        new OAT\Property(property: 'tip', type: 'string'),
        new OAT\Property(property: 'flavor', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'ingredient_notes', type: 'object', additionalProperties: new OAT\AdditionalProperties(type: 'string')),
    ],
)]
final class CocktailTranslation
{
}
