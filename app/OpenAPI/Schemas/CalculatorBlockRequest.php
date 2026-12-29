<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\Enums\CalculatorBlockTypeEnum;

#[OA\Schema(required: ['label', 'variable_name', 'value', 'type', 'settings', 'sort'])]
readonly class CalculatorBlockRequest
{
    public function __construct(
        #[OA\Property()]
        public string $label,
        #[OA\Property(property: 'variable_name')]
        public string $variableName,
        #[OA\Property()]
        public string $value,
        #[OA\Property()]
        public CalculatorBlockTypeEnum $type,
        #[OA\Property()]
        public CalculatorBlockSettings $settings,
        #[OA\Property()]
        public ?string $description = null,
        #[OA\Property()]
        public int $sort = 1,
    ) {
    }

    /**
     * @param array<string, mixed> $source
     */
    public static function fromArray(array $source): self
    {
        $validSettings = ['suffix', 'prefix', 'decimal_places'];
        $settings = array_intersect_key($source['settings'] ?? [], array_flip($validSettings));

        $settings = new CalculatorBlockSettings();
        $settings->suffix = $source['settings']['suffix'] ?? null;
        $settings->prefix = $source['settings']['prefix'] ?? null;
        $settings->decimalPlaces = isset($source['settings']['decimal_places']) ? (int) $source['settings']['decimal_places'] : null;

        return new self(
            $source['label'],
            $source['variable_name'],
            $source['value'] ?? '',
            CalculatorBlockTypeEnum::from($source['type']),
            $settings,
            $source['description'] ?? null,
            (int) $source['sort'],
        );
    }
}
