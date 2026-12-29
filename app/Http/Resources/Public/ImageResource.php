<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources\Public;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Image
 */
#[OA\Schema(
    schema: 'PublicImageResource',
    description: 'Public details about an image',
    properties: [
       new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1, description: 'Sort order of the image')),
       new OA\Property(property: 'placeholder_hash', schema: new OA\Schema(type: 'string', example: 'abc123', description: 'Placeholder hash for the image, used for lazy loading')),
       new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', format: 'uri', example: 'https://example.com/image.jpg', description: 'URL of the image')),
       new OA\Property(property: 'copyright', schema: new OA\Schema(type: 'string', nullable: true, example: 'Author name', description: 'Copyright information for the image')),
    ],
    required: ['sort', 'placeholder_hash', 'url', 'copyright'],
)]
class ImageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray($request)
    {
        return [
            'sort' => $this->sort,
            'placeholder_hash' => $this->placeholder_hash,
            'url' => $this->getImageUrl(),
            'copyright' => $this->copyright,
        ];
    }
}
