<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class SuccessfulResponse extends OA\Response
{
    public function __construct(
        int|string|null $response = 200,
        ?string $description = 'Successful response',
        ?array $headers = [],
        OA\MediaType|OA\MediaType\Json|OA\MediaType\Xml|OA\Attachable|array|null $content = null,
    ) {
        $headers = array_merge([
            new OA\Header(header: 'x-ratelimit-limit', description: 'Max number of attempts.', schema: new OA\Schema(type: 'integer')),
            new OA\Header(header: 'x-ratelimit-remaining', description: 'Remaining number of attempts.', schema: new OA\Schema(type: 'integer')),
        ], $headers);

        parent::__construct(response: $response, description: $description, headers: $headers, content: $content);
    }
}
