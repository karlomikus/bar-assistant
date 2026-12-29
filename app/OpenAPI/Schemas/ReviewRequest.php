<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['content'])]
class ReviewRequest
{
    #[OA\Property(schema: new OA\Schema(type: 'string', maxLength: 5000, example: 'A great cocktail, well balanced.'))]
    public string $content;
}
