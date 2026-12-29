<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['ingredients'])]
class ShoppingListRequest
{
    /** @var array<mixed> */
    #[OA\Property(schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
        new OA\Property(property: 'quantity', schema: new OA\Schema(type: 'integer')),
    ])))]
    public array $ingredients;
}
