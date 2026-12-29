<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Image
 */
#[OA\Schema(
    schema: 'Image',
    description: 'Image attached to a specific resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the image')),
        new OA\Property(property: 'file_path', schema: new OA\Schema(type: 'string', example: 'cocktails/1/image.jpg', description: 'The file path of the image')),
        new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', nullable: true, example: 'http://example.com/uploads/cocktails/1/image.jpg', description: 'The URL of the image')),
        new OA\Property(property: 'thumb_url', schema: new OA\Schema(type: 'string', nullable: true, example: 'http://example.com/uploads/cocktails/1/thumb', description: 'The thumbnail URL of the image')),
        new OA\Property(property: 'copyright', schema: new OA\Schema(type: 'string', nullable: true, example: 'Image copyright', description: 'The copyright information of the image')),
        new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1, description: 'The sort order of the image')),
        new OA\Property(property: 'placeholder_hash', schema: new OA\Schema(type: 'string', nullable: true, example: '1QcSHQRnh493V4dIh4eXh1h4kJUI', description: 'The placeholder hash for the image')),
    ],
    required: ['id', 'file_path', 'url', 'copyright', 'sort', 'placeholder_hash']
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
            'id' => $this->id,
            'file_path' => $this->file_path,
            'url' => $this->getImageUrl(),
            'thumb_url' => $this->getImageThumbUrl(),
            'copyright' => $this->copyright,
            'sort' => $this->sort,
            'placeholder_hash' => $this->placeholder_hash,
        ];
    }
}
