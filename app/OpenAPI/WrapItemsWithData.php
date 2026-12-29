<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class WrapItemsWithData extends OA\MediaType\Json
{
    /**
     * @param class-string $className
     */
    public function __construct(string $className)
    {
        parent::__construct(properties: [new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: $className)))], required: ['data']);
    }
}
