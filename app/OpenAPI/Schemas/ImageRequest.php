<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['image', 'sort'])]
readonly class ImageRequest
{
    public function __construct(
        #[OA\Property(schema: new OA\Schema(format: 'binary', description: 'Image file. Base64 encoded images also supported. Max 50MB'))]
        public ?string $image,
        #[OA\Property(schema: new OA\Schema(description: 'Existing image id, used to update an existing image'))]
        public ?int $id = null,
        #[OA\Property(schema: new OA\Schema(example: 1))]
        public int $sort = 1,
        #[OA\Property(schema: new OA\Schema(example: 'Image copyright'))]
        public ?string $copyright = null,
    ) {
    }
}
