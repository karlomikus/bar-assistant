<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Glass
 */
#[OA\Schema(
    schema: 'Glass',
    description: 'Represents glassware',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the glassware')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Lowball', description: 'The name of the glassware')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Glass for smaller cocktails', description: 'The description of the glassware')),
        new OA\Property(property: 'cocktails_count', schema: new OA\Schema(type: 'integer', example: 32, description: 'The number of cocktails that use this glassware')),
        new OA\Property(property: 'volume', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: 120.0, description: 'The volume of the glassware')),
        new OA\Property(property: 'volume_units', schema: new OA\Schema(type: 'string', nullable: true, example: 'ml', description: 'The volume units of the glassware')),
        new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Glassware images')),
    ],
    required: ['id', 'name', 'description', 'cocktails_count', 'volume', 'volume_units']
)]
class GlassResource extends JsonResource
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
            'description' => $this->description,
            'volume' => $this->volume,
            'volume_units' => $this->volume_units,
            'cocktails_count' => $this->whenCounted('cocktails'),
            'images' => $this->when(
                $this->relationLoaded('images'),
                fn () => ImageResource::collection($this->images)
            ),
        ];
    }
}
