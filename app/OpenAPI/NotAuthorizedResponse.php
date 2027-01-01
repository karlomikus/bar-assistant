<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;
use Kami\Cocktail\OpenAPI\Schemas\APIError;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class NotAuthorizedResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: 403, description: 'You are not authorized for this action.', content: [
            new OA\MediaType\Json(properties: ['data' => new OA\Schema(type: 'object', ref: APIError::class)]),
        ], headers: [
            new OA\Header(header: 'x-ratelimit-limit', description: 'Max number of attempts.', schema: OA\Type::Integer),
            new OA\Header(header: 'x-ratelimit-remaining', description: 'Remaining number of attempts.', schema: OA\Type::Integer),
        ]);
    }
}
