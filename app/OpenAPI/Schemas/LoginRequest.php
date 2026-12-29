<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['email', 'password'])]
class LoginRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'admin@example.com', format: 'email', maxLength: 255))]
    public string $email;
    #[OA\Property(schema: new OA\Schema(example: 'password', format: 'password', maxLength: 255))]
    public string $password;
    #[OA\Property(property: 'token_name', schema: new OA\Schema(example: 'My device', maxLength: 255))]
    public ?string $tokenName = null;
}
