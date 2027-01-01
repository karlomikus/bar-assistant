<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['name', 'currency'])]
class PriceCategoryRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'Amazon (DE)'))]
    public string $name;
    #[OA\Property(schema: new OA\Schema(example: 'Current price on amazon.de'))]
    public ?string $description = null;
    #[OA\Property(schema: new OA\Schema(example: 'EUR', format: 'ISO 4217'))]
    public string $currency;

    public static function fromLaravelRequest(Request $request): self
    {
        $result = new self();

        $name = $request->input('name');
        $currency = $request->input('currency');
        $description = $request->input('description');
        $result->name = $name;
        $result->currency = $currency;
        $result->description = $description;

        return $result;
    }
}
