<?php

declare(strict_types=1);

namespace Kami\Cocktail\External\Import;

use OpenApi\Spec as OA;

#[OA\Schema(type: 'string')]
enum DuplicateActionsEnum: string
{
    case None = 'none';
    case Skip = 'skip';
    case Overwrite = 'overwrite';
}
