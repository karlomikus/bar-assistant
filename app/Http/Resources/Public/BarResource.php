<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources\Public;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Bar
 */
#[OA\Schema(
    schema: 'PublicBarResource',
    description: 'Public details about a bar',
    properties: [
       new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Unique number that can be used to reference a specific bar.')),
       new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'bar-name-1', description: 'Unique string that can be used to reference a specific bar.')),
       new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Bar name', description: 'Name of the bar')),
       new OA\Property(property: 'subtitle', schema: new OA\Schema(type: 'string', nullable: true, example: 'A short subtitle of a bar', description: 'Optional short quip about the bar')),
       new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Bar description', description: 'Description of the bar')),
       new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Images associated with the bar')),
       new OA\Property(property: 'is_menu_enabled', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar has enabled its menu for public viewing')),
    ],
    required: ['id', 'slug', 'name', 'subtitle', 'description', 'images', 'is_menu_enabled'],
)]
class BarResource extends JsonResource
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
            'slug' => $this->slug,
            'name' => $this->name,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'images' => ImageResource::collection($this->images),
            'is_menu_enabled' => $this->menu->is_enabled ?? false,
        ];
    }
}
