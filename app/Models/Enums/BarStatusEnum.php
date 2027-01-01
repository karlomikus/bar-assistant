<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models\Enums;

use OpenApi\Spec as OA;

#[OA\Schema(type: 'string')]
enum BarStatusEnum: string
{
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Deactivated = 'deactivated';
}
