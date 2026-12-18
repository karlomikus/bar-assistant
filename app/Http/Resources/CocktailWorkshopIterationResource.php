<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Illuminate\Http\Resources\Json\JsonResource;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;

/**
 * @mixin \Kami\Cocktail\Models\CocktailWorkshopIteration
 */
#[OAT\Schema(
    schema: 'CocktailWorkshopIteration',
    description: 'Immutable trial snapshot of a workshop draft',
    properties: [
        new OAT\Property(property: 'id', type: 'integer', example: 1),
        new OAT\Property(property: 'version', type: 'integer', example: 1),
        new OAT\Property(property: 'cocktail_method_id', type: 'integer', nullable: true),
        new OAT\Property(property: 'glass_id', type: 'integer', nullable: true),
        new OAT\Property(property: 'abv', type: 'number', format: 'float', nullable: true, example: 24.5),
        new OAT\Property(property: 'volume_ml', type: 'number', format: 'float', nullable: true, example: 135.0),
        new OAT\Property(property: 'rating', type: 'number', format: 'float', nullable: true, example: 4.0, minimum: 0.5, maximum: 5.0),
        new OAT\Property(property: 'tasting_notes', type: 'string', nullable: true),
        new OAT\Property(property: 'ingredients_snapshot', type: 'array', items: new OAT\Items(
            type: 'object',
            properties: [
                new OAT\Property(property: 'ingredient_id', type: 'integer', nullable: true),
                new OAT\Property(property: 'ingredient_name', type: 'string', nullable: true),
                new OAT\Property(property: 'amount', type: 'number', format: 'float'),
                new OAT\Property(property: 'units', type: 'string'),
                new OAT\Property(property: 'sort', type: 'integer'),
                new OAT\Property(property: 'optional', type: 'boolean'),
                new OAT\Property(property: 'note', type: 'string', nullable: true),
            ]
        )),
        new OAT\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OAT\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    required: ['id', 'version', 'ingredients_snapshot', 'created_at'],
)]
class CocktailWorkshopIterationResource extends JsonResource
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
            'version' => $this->version,
            'cocktail_method_id' => $this->cocktail_method_id,
            'glass_id' => $this->glass_id,
            'abv' => $this->abv,
            'volume_ml' => $this->volume_ml,
            'rating' => $this->rating !== null ? (float) $this->rating : null,
            'tasting_notes' => $this->tasting_notes,
            'ingredients_snapshot' => array_map(
                static fn (array $row): array => WorkshopSnapshotIngredient::fromArray($row)->toArray(),
                $this->ingredients_snapshot ?? [],
            ),
            'created_at' => $this->created_at?->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];
    }
}
