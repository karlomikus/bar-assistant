<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['note', 'resource_id', 'resource'])]
class NoteRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'Note text'))]
    public string $note;
    #[OA\Property(property: 'resource_id', schema: new OA\Schema(example: 1))]
    public int $resourceId;
    #[OA\Property(schema: new OA\Schema(example: 'cocktail'))]
    public string $resource;
}
