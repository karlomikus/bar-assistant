<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['errors', 'message'])]
class ValidationError
{
    #[OA\Property(schema: new OA\Schema(example: 'The cocktail name must be a string. (and 2 more errors)'))]
    public string $message;
    /** @var array<mixed> */
    #[OA\Property(schema: new OA\Schema(type: 'object', additionalProperties: new OA\Schema\AdditionalProperties(type: 'array', items: new OA\Schema\Items(type: 'string'))))]
    public array $errors;
}
