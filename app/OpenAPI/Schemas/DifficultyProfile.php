<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    schema: 'DifficultyProfile',
    description: 'The automatic score is retained even after a manual level correction.',
    required: ['score', 'level', 'reasons', 'version', 'manual', 'insufficient'],
    properties: [
        new OAT\Property(property: 'score', type: 'integer'),
        new OAT\Property(property: 'level', type: 'integer', enum: [1, 2, 3]),
        new OAT\Property(property: 'reasons', type: 'array', items: new OAT\Items(type: 'string')),
        new OAT\Property(property: 'version', type: 'string'),
        new OAT\Property(property: 'manual', type: 'boolean'),
        new OAT\Property(property: 'insufficient', type: 'boolean'),
    ],
)]
final class DifficultyProfile
{
}
