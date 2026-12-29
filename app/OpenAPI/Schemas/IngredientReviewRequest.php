<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['content'])]
class IngredientReviewRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'Smoky and complex, great value.'))]
    public string $content;

    #[OA\Property(schema: new OA\Schema(type: 'string', nullable: true, enum: ['avoid', 'decent', 'recommend'], example: 'recommend'))]
    public ?string $recommendation = null;
}
