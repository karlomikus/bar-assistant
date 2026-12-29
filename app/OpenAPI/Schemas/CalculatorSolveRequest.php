<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['inputs'])]
readonly class CalculatorSolveRequest
{
    /**
     * @param array<string, string> $inputs
     */
    public function __construct(
        #[OA\Property(schema: new OA\Schema(type: 'object', additionalProperties: new OA\Schema\AdditionalProperties(type: 'string')))]
        public array $inputs,
    ) {
    }

    /**
     * @param array<string, mixed> $source
     */
    public static function fromArray(array $source): self
    {
        return new self(
            $source['inputs'],
        );
    }
}
