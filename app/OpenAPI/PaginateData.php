<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI;

use OpenApi\Spec as OA;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
class PaginateData extends OA\MediaType\Json
{
    /**
     * @param class-string $className
     * @param array<\OpenApi\Spec\Property> $meta
     */
    public function __construct(string $className, array $meta = [])
    {
        parent::__construct(properties: [
            new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: $className), description: 'The data for the current page')),
            new OA\Property(property: 'links', schema: new OA\Schema(type: 'object', properties: [
                new OA\Property(property: 'first', schema: new OA\Schema(type: 'string', nullable: true, description: 'Link to the first page')),
                new OA\Property(property: 'last', schema: new OA\Schema(type: 'string', nullable: true, description: 'Link to the last page')),
                new OA\Property(property: 'prev', schema: new OA\Schema(type: 'string', nullable: true, description: 'Link to the previous page')),
                new OA\Property(property: 'next', schema: new OA\Schema(type: 'string', nullable: true, description: 'Link to the next page')),
            ], description: 'Links for pagination')),
            new OA\Property(property: 'meta', schema: new OA\Schema(type: 'object', properties: [
                new OA\Property(property: 'current_page', schema: new OA\Schema(type: 'integer', description: 'The current page number')),
                new OA\Property(property: 'from', schema: new OA\Schema(type: 'integer', description: 'The starting index of the current page')),
                new OA\Property(property: 'last_page', schema: new OA\Schema(type: 'integer', description: 'The last page number')),
                new OA\Property(property: 'links', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', nullable: true, description: 'The URL of the link')),
                    new OA\Property(property: 'label', schema: new OA\Schema(type: 'string', nullable: true, description: 'The label of the link')),
                    new OA\Property(property: 'active', schema: new OA\Schema(type: 'boolean', nullable: true, description: 'Whether the link is active')),
                ], description: 'Links for pagination'))),
                new OA\Property(property: 'path', schema: new OA\Schema(type: 'string', description: 'The path of the current page')),
                new OA\Property(property: 'per_page', schema: new OA\Schema(type: 'integer', description: 'The number of items per page')),
                new OA\Property(property: 'to', schema: new OA\Schema(type: 'integer', description: 'The ending index of the current page')),
                new OA\Property(property: 'total', schema: new OA\Schema(type: 'integer', description: 'The total number of items')),
                ...$meta,
            ])),
        ]);
    }
}
