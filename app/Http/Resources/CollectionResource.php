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
        'id' => new OA\Schema(type: 'integer', example: 1),
        'name' => new OA\Schema(type: 'string', example: 'Collection name'),
        'description' => new OA\Schema(type: 'string', nullable: true, example: 'Collection description'),
        'is_bar_shared' => OA\Type::Boolean,
        'created_at' => new OA\Schema(format: 'date-time', example: '2023-05-14T21:23:40.000000Z'),
        'created_user' => new OA\Schema(ref: UserBasicResource::class),
        'cocktails' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CocktailBasicResource::class)),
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
