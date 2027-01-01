<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['name'])]
class UtensilRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'Shaker'))]
    public string $name;
    #[OA\Property(schema: new OA\Schema(example: 'Used to shake ingredients'))]
    public ?string $description = null;

    public static function fromLaravelRequest(Request $request): self
    {
        $result = new self();

        $result->name = $request->input('name');
        $result->description = $request->input('description');

        return $result;
    }
}
