<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['name'])]
readonly class CalculatorRequest
{
    /**
     * @param array<CalculatorBlockRequest> $blocks
     */
    public function __construct(
        #[OA\Property()]
        public string $name,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: CalculatorBlockRequest::class)))]
        public array $blocks,
        #[OA\Property()]
        public ?string $description = null,
    ) {
    }

    /**
     * @param array<mixed> $source
     */
    public static function fromArray(array $source): self
    {
        $blocks = [];
        foreach ($source['blocks'] ?? [] as $block) {
            $blocks[] = CalculatorBlockRequest::fromArray($block);
        }

        return new self(
            $source['name'],
            $blocks,
            $source['description'] ?? null,
        );
    }
}
