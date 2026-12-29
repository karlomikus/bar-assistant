<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Calculator
 */
#[OA\Schema(
    schema: 'Calculator',
    description: 'Represents a calculator with basic information',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the calculator')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Calculator name', description: 'The name of the calculator')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Calculator description', description: 'The description of the calculator')),
        new OA\Property(
            property: 'blocks',
            schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: CalculatorBlockResource::class), description: 'The blocks of the calculator')
        ),
    ],
    required: ['id', 'name', 'blocks']
)]
class CalculatorResource extends JsonResource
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
            'blocks' => CalculatorBlockResource::collection($this->blocks),
        ];
    }
}
