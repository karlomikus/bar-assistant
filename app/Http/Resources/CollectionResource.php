<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Collection
 */
#[OA\Schema(
    schema: 'Collection',
    description: 'Collection resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1)),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Collection name')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Collection description')),
        new OA\Property(property: 'is_bar_shared', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'created_at', schema: new OA\Schema(format: 'date-time', example: '2023-05-14T21:23:40.000000Z')),
        new OA\Property(property: 'created_user', schema: new OA\Schema(ref: UserBasicResource::class)),
        new OA\Property(property: 'cocktails', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailBasicResource::class))),
    ],
    required: ['id', 'name', 'description', 'is_bar_shared', 'created_at']
)]
class CollectionResource extends JsonResource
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
            'is_bar_shared' => $this->is_bar_shared,
            'created_at' => $this->created_at->toAtomString(),
            'created_user' => $this->whenLoaded('barMembership', fn () => new UserBasicResource($this->barMembership->user)),
            'cocktails' => CocktailBasicResource::collection($this->whenLoaded('cocktails')),
        ];
    }
}
