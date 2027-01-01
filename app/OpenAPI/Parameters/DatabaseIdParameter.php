<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Parameters;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER | \Attribute::IS_REPEATABLE)]
class DatabaseIdParameter extends OA\Parameter
{
    public function __construct()
    {
        parent::__construct(name: 'id', in: 'path', required: true, description: 'Database id of a resource', schema: new OA\Schema(type: 'integer'));
    }
}
