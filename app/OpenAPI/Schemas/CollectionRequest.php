<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['name'])]
class CollectionRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'My summer cocktails', description: 'Name of the collection'))]
    public string $name;
    #[OA\Property(schema: new OA\Schema(example: 'Refreshing cocktails for a hot summer day.', description: 'A short description of the collection'))]
    public ?string $description = null;
    #[OA\Property(property: 'is_bar_shared', schema: new OA\Schema(example: false, description: 'Whether the collection should be shared with the bar. Shared collections are visible to all bar members. Default `false`.'))]
    public bool $isBarShared = false;
    /** @var int[] */
    #[OA\Property(schema: new OA\Schema(example: [1, 2, 3], description: 'List of cocktail ids that belong to this collection', items: new OA\Schema\Items(type: 'integer')))]
    public array $cocktails = [];
}
