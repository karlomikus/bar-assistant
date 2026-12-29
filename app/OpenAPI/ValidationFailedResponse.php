<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;
use Kami\Cocktail\OpenAPI\Schemas\ValidationError;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class ValidationFailedResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: 422, description: 'Request validation failed.', content: [
            new OA\MediaType\Json(ref: ValidationError::class),
        ], headers: [
            new OA\Header(header: 'x-ratelimit-limit', description: 'Max number of attempts.', schema: new OA\Schema(type: 'integer')),
            new OA\Header(header: 'x-ratelimit-remaining', description: 'Remaining number of attempts.', schema: new OA\Schema(type: 'integer')),
        ]);
    }
}
