<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\ComplexIngredient
 */
#[OA\Schema(
    schema: 'IngredientPart',
    description: 'Represents a part of a complex ingredient with amount',
    properties: [
        new OA\Property(property: 'amount', schema: new OA\Schema(type: 'number', format: 'float', example: 200.0, description: 'The amount of this part')),
        new OA\Property(property: 'amount_max', schema: new OA\Schema(type: 'number', format: 'float', nullable: true, example: null, description: 'The maximum amount range')),
        new OA\Property(property: 'units', schema: new OA\Schema(type: 'string', example: 'ml', description: 'The units of measurement')),
        new OA\Property(property: 'note', schema: new OA\Schema(type: 'string', nullable: true, example: 'freshly squeezed', description: 'Optional note for this part')),
        new OA\Property(property: 'ingredient', schema: new OA\Schema(ref: IngredientBasicResource::class, description: 'The ingredient used in this part')),
    ],
    required: ['amount', 'units', 'note', 'ingredient']
)]
class IngredientPartResource extends JsonResource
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
            'amount' => $this->amount,
            'amount_max' => $this->amount_max,
            'units' => $this->units,
            'note' => $this->note,
            'ingredient' => new IngredientBasicResource($this->ingredient),
        ];
    }
}
