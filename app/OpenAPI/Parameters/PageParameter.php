<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Parameters;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER | \Attribute::IS_REPEATABLE)]
class PageParameter extends OA\Parameter
{
    public function __construct()
    {
        parent::__construct(name: 'page', in: 'query', description: 'Set current page number', schema: new OA\Schema(type: 'integer'));
    }
}
