<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use OpenApi\Attributes as OAT;

#[OAT\Schema(
    schema: 'PreparationStep',
    description: 'An instruction referencing an ingredient in this bar. Transfer after measuring moves the jigger contents and does not consume the ingredient twice. Duration is in seconds only when specified.',
    required: ['step', 'action', 'ingredient_id', 'amount', 'amount_max', 'units', 'source', 'target', 'tool', 'duration', 'description_zh', 'caution', 'optional', 'alternatives'],
    properties: [
        new OAT\Property(property: 'step', type: 'integer', minimum: 1),
        new OAT\Property(property: 'action', type: 'string', enum: PreparationStep::ACTIONS),
        new OAT\Property(property: 'ingredient_id', type: ['integer', 'null']),
        new OAT\Property(property: 'amount', type: ['number', 'null']),
        new OAT\Property(property: 'amount_max', type: ['number', 'null']),
        new OAT\Property(property: 'units', type: ['string', 'null']),
        new OAT\Property(property: 'source', type: ['string', 'null'], enum: [...PreparationStep::CONTAINERS, null]),
        new OAT\Property(property: 'target', type: 'string', enum: PreparationStep::CONTAINERS),
        new OAT\Property(property: 'tool', type: ['string', 'null']),
        new OAT\Property(property: 'duration', type: ['number', 'null']),
        new OAT\Property(property: 'ice_ml', type: 'number', minimum: 0.1, maximum: 1200, description: 'Practice ice displacement in ml. Only for ice actions without an ingredient. Not a recipe quantity or melted water.'),
        new OAT\Property(property: 'ice_kind', type: 'string', enum: PreparationStep::ICE_KINDS, description: 'Simulated ice shape. Only for ice actions without an ingredient.'),
        new OAT\Property(property: 'description_zh', type: 'string'),
        new OAT\Property(property: 'caution', type: ['string', 'null']),
        new OAT\Property(property: 'optional', type: 'boolean'),
        new OAT\Property(property: 'alternatives', type: 'array', items: new OAT\Items(type: 'string')),
    ],
)]
final class PreparationStep
{
    public const array ACTIONS = [
        'measure', 'pour', 'transfer', 'ice', 'shake', 'dryShake', 'stir', 'muddle', 'blend',
        'layer', 'strain', 'doubleStrain', 'chill', 'rim', 'top', 'express', 'garnish', 'finish',
    ];

    public const array CONTAINERS = ['glass', 'jigger', 'shaker', 'mixing', 'blender'];

    public const array ICE_KINDS = ['cube', 'block', 'crushed', 'sphere'];

    public const array ADDITIONS = ['measure', 'pour', 'layer', 'top'];

    public const array TRANSFERS = ['transfer', 'strain', 'doubleStrain'];
}
