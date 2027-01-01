<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['name'])]
readonly class TagRequest
{
    public function __construct(
        #[OA\Property(schema: new OA\Schema(type: 'string', maxLength: 255, example: 'Floral'))]
        public string $name,
    ) {
    }

    public static function fromLaravelRequest(Request $request): self
    {
        return new self(
            name: $request->string('name')->toString(),
        );
    }
}
