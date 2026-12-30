<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Ingredient
 */
#[OA\Schema(
    schema: 'IngredientTree',
    description: 'Represents an ingredient tree with its children',
    properties: [
        'ingredient' => new OA\Schema(ref: IngredientBasicResource::class),
        'children' => new OA\Schema(type: 'array', description: 'Recursive list of child ingredients', items: new OA\Schema\Items(ref: self::class)),
    ],
    required: ['ingredient', 'children']
)]
class IngredientTreeResource extends JsonResource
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
            'ingredient' => new IngredientBasicResource($this),
            'children' => $this->allChildren->isNotEmpty() ? self::collection($this->allChildren) : [],
        ];
    }
}
