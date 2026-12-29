<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\ValueObjects\CalculatorResult
 */
#[OA\Schema(
    schema: 'CalculatorResult',
    description: 'Represents the result of a calculator',
    properties: [
        new OA\Property(property: 'inputs', schema: new OA\Schema(type: 'object', additionalProperties: new OA\Schema\AdditionalProperties(type: 'string'), description: 'The inputs of the calculator')),
        new OA\Property(property: 'results', schema: new OA\Schema(type: 'object', additionalProperties: new OA\Schema\AdditionalProperties(type: 'string'), description: 'The results of the calculator')),
    ],
    required: ['inputs', 'results']
)]
class CalculatorResultResource extends JsonResource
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
            'inputs' => array_map(strval(...), $this->inputs),
            'results' => array_map(strval(...), $this->results),
        ];
    }
}
