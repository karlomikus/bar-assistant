<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    schema: 'GearTranslation',
    required: ['name', 'model', 'description'],
    properties: [
        new OAT\Property(property: 'name', type: 'string'),
        new OAT\Property(property: 'model', type: 'string'),
        new OAT\Property(property: 'description', type: 'string'),
    ],
)]
final class GearTranslation
{
}
