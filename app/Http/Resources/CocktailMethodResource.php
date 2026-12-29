<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\CocktailMethod
 */
#[OA\Schema(
    schema: 'CocktailMethod',
    description: 'Cocktail method resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Cocktail method ID')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Shake', description: 'Cocktail method name')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Shake with ice to chill and dilute', description: 'Cocktail method description')),
        new OA\Property(property: 'dilution_percentage', schema: new OA\Schema(type: 'integer', minimum: 0, maximum: 100, example: 20, description: 'Dilution percentage')),
        new OA\Property(property: 'cocktails_count', schema: new OA\Schema(type: 'integer', example: 32, description: 'Number of cocktails using this method')),
    ],
    required: ['id', 'name', 'description', 'dilution_percentage'],
)]
class CocktailMethodResource extends JsonResource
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
            'dilution_percentage' => $this->dilution_percentage,
            'cocktails_count' => $this->whenCounted('cocktails'),
        ];
    }
}
