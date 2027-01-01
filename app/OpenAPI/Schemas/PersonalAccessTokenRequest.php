<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\Enums\AbilityEnum;

#[OA\Schema(required: ['abilities'])]
class PersonalAccessTokenRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'user_generated'))]
    public ?string $name = null;
    /** @var AbilityEnum[] */
    #[OA\Property(schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: AbilityEnum::class)))]
    public array $abilities;
    #[OA\Property(property: 'expires_at', schema: new OA\Schema(example: '2023-05-14T21:23:40.000000Z'))]
    public ?string $expiresAt = null;
}
