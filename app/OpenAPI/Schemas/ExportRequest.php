<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\External\ExportTypeEnum;
use Kami\Cocktail\External\ForceUnitConvertEnum;

#[OA\Schema()]
class ExportRequest
{
    #[OA\Property()]
    public ExportTypeEnum $type;

    #[OA\Property()]
    public ForceUnitConvertEnum $units;

    #[OA\Property(property: 'bar_id')]
    public int $barId;
}
