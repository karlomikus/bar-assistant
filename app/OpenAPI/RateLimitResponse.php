<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class RateLimitResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: 429, description: 'Reached rate limit.', headers: [
            new OA\Header(header: 'x-ratelimit-limit', description: 'Max number of attempts.', schema: new OA\Schema(type: 'integer')),
            new OA\Header(header: 'x-ratelimit-remaining', description: 'Remaining number of attempts.', schema: new OA\Schema(type: 'integer')),
        ]);
    }
}
