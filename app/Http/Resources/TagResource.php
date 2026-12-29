<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Tag
 */
#[OA\Schema(
    schema: 'Tag',
    description: 'Represents a tag with basic information',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the tag')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Floral', description: 'The name of the tag')),
        new OA\Property(property: 'cocktails_count', schema: new OA\Schema(type: 'integer', example: 12, description: 'The number of cocktails associated with the tag')),
    ],
    required: ['id', 'name', 'cocktails_count']
)]
class TagResource extends JsonResource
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
            'name' => $this->name,
            'cocktails_count' => $this->whenCounted('cocktails'),
        ];
    }
}
