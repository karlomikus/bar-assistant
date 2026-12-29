<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['type', 'message'])]
class APIError
{
    #[OA\Property(schema: new OA\Schema(example: 'api_error'))]
    public string $type;
    #[OA\Property(schema: new OA\Schema(example: 'Resource record not found.'))]
    public string $message;
}
