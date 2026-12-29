<?php

declare(strict_types=1);

namespace Kami\Cocktail\External;

use OpenApi\Spec as OA;

#[OA\Schema(type: 'string')]
enum ForceUnitConvertEnum: string
{
    case Original = 'none';
    case Ml = 'ml';
    case Oz = 'oz';
    case Cl = 'cl';
}
