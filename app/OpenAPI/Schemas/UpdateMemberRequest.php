<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['role_id'])]
class UpdateMemberRequest
{
    #[OA\Property(property: 'role_id', schema: new OA\Schema(type: 'integer', enum: [1, 3, 4], example: 1))]
    public int $roleId;
}
