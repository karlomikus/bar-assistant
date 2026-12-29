<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema()]
class CalculatorBlockSettings
{
    #[OA\Property()]
    public ?string $suffix = null;
    #[OA\Property()]
    public ?string $prefix = null;
    #[OA\Property(property: 'decimal_places')]
    public ?int $decimalPlaces = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'suffix' => $this->suffix,
            'prefix' => $this->prefix,
            'decimal_places' => $this->decimalPlaces,
        ];
    }
}
