<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\OpenAPI\Schemas\CalculatorBlockSettings;

/**
 * @mixin \Kami\Cocktail\Models\CalculatorBlock
 */
#[OA\Schema(
    schema: 'CalculatorBlock',
    description: 'Represents a calculator block with basic information',
    properties: [
        new OA\Property(property: 'label', schema: new OA\Schema(type: 'string', example: 'Block label', description: 'The label of the block')),
        new OA\Property(property: 'variable_name', schema: new OA\Schema(type: 'string', example: 'block_variable_name', description: 'The variable name of the block')),
        new OA\Property(property: 'value', schema: new OA\Schema(type: 'string', example: 'block_value', description: 'The value of the block')),
        new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1, description: 'The sort order of the block')),
        new OA\Property(property: 'type', schema: new OA\Schema(type: 'string', example: 'number', description: 'The type of the block')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Block description', description: 'The description of the block')),
        new OA\Property(property: 'settings', schema: new OA\Schema(ref: CalculatorBlockSettings::class, description: 'The settings of the block')),
    ],
    required: ['sort', 'label', 'variable_name', 'value', 'description', 'settings']
)]
class CalculatorBlockResource extends JsonResource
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
            'label' => $this->label,
            'variable_name' => $this->variable_name,
            'value' => $this->value,
            'sort' => $this->sort,
            'type' => $this->type->value,
            'description' => $this->description,
            'settings' => [
                'suffix' => $this->settings->suffix ?? null,
                'prefix' => $this->settings->prefix ?? null,
                'decimal_places' => $this->settings->decimal_places ?? null,
            ],
        ];
    }
}
