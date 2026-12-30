<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Menu
 */
#[OA\Schema(
    schema: 'Menu',
    description: 'Menu resource',
    properties: [
        'id' => new OA\Schema(example: 1, type: 'integer', description: 'Menu ID'),
        'is_enabled' => new OA\Schema(type: 'boolean', example: true, description: 'Is menu enabled'),
        'created_at' => new OA\Schema(format: 'date-time', type: 'string', description: 'Creation date'),
        'updated_at' => new OA\Schema(format: 'date-time', type: 'string', description: 'Last update date', nullable: true),
        'categories' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: MenuCategoryResource::class), description: 'Menu categories'),
    ],
    required: ['id', 'is_enabled', 'created_at', 'updated_at', 'categories']
)]
class MenuResource extends JsonResource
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
            'is_enabled' => (bool) $this->is_enabled,
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
            'categories' => MenuCategoryResource::collection($this->categories),
        ];
    }
}
