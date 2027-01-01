<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models\Enums;

use OpenApi\Spec as OA;

#[OA\Schema(type: 'string')]
enum MenuItemTypeEnum: string
{
    case Cocktail = 'cocktail';
    case Ingredient = 'ingredient';
}
