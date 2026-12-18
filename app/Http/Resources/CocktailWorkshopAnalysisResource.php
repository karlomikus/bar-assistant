<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Illuminate\Http\Resources\Json\JsonResource;
use BarAssistant\Domain\Workshop\WorkshopRatioEntry;
use BarAssistant\Domain\Workshop\SuggestedIngredient;
use BarAssistant\Domain\Workshop\SimilarCocktailMatch;
use BarAssistant\Domain\Workshop\WorkshopTraceIngredient;
use BarAssistant\Application\Workshop\DTO\WorkshopAnalysisResult;

/**
 * @mixin \BarAssistant\Application\Workshop\DTO\WorkshopAnalysisResult
 */
#[OAT\Schema(
    schema: 'CocktailWorkshopAnalysis',
    description: 'Live analysis result of a cocktail workshop draft',
    properties: [
        new OAT\Property(property: 'metrics', type: 'object', properties: [
            new OAT\Property(property: 'abv', type: 'number', format: 'float', nullable: true, example: 24.5, description: 'Null when no method (dilution) is selected'),
            new OAT\Property(property: 'volume_ml', type: 'number', format: 'float', example: 105.0, description: 'Total volume before dilution'),
            new OAT\Property(property: 'diluted_volume_ml', type: 'number', format: 'float', example: 126.0),
            new OAT\Property(property: 'alcohol_units', type: 'number', format: 'float', example: 2.4),
            new OAT\Property(property: 'calories', type: 'integer', example: 165),
            new OAT\Property(property: 'ratio_bar', type: 'array', items: new OAT\Items(type: 'object', properties: [
                new OAT\Property(property: 'ingredient_id', type: 'integer', nullable: true),
                new OAT\Property(property: 'name', type: 'string'),
                new OAT\Property(property: 'color', type: 'string', nullable: true, example: '#f0a30a'),
                new OAT\Property(property: 'volume_ml', type: 'number', format: 'float', example: 45.0),
                new OAT\Property(property: 'percentage', type: 'number', format: 'float', example: 42.8),
            ])),
            new OAT\Property(property: 'trace_ingredients', type: 'array', items: new OAT\Items(type: 'object', properties: [
                new OAT\Property(property: 'ingredient_id', type: 'integer', nullable: true),
                new OAT\Property(property: 'name', type: 'string'),
                new OAT\Property(property: 'amount', type: 'number', format: 'float', example: 2.0),
                new OAT\Property(property: 'units', type: 'string', example: 'dash'),
            ]), description: 'Ingredients with non-convertible units (dashes, drops, ...) not included in the ratio bar'),
            new OAT\Property(property: 'glass_fit', type: 'object', nullable: true, properties: [
                new OAT\Property(property: 'glass_volume_ml', type: 'number', format: 'float', example: 240.0),
                new OAT\Property(property: 'diluted_volume_ml', type: 'number', format: 'float', example: 126.0),
                new OAT\Property(property: 'fill_percentage', type: 'number', format: 'float', example: 52.5),
                new OAT\Property(property: 'status', type: 'string', enum: ['under', 'good', 'overflow']),
            ]),
            new OAT\Property(property: 'taste_descriptors', type: 'array', items: new OAT\Items(type: 'string')),
            new OAT\Property(property: 'missing_from_shelf_ingredient_ids', type: 'array', items: new OAT\Items(type: 'integer')),
        ]),
        new OAT\Property(property: 'similar_cocktails', type: 'array', items: new OAT\Items(type: 'object', properties: [
            new OAT\Property(property: 'cocktail_id', type: 'integer', example: 42),
            new OAT\Property(property: 'name', type: 'string', example: 'Negroni'),
            new OAT\Property(property: 'score', type: 'number', format: 'float', example: 0.8732),
            new OAT\Property(property: 'shared_ingredient_ids', type: 'array', items: new OAT\Items(type: 'integer')),
            new OAT\Property(property: 'missing_from_draft', type: 'array', items: new OAT\Items(type: 'integer'), description: 'Ingredient IDs of the matched cocktail that are not in the draft'),
            new OAT\Property(property: 'extra_in_draft', type: 'array', items: new OAT\Items(type: 'integer'), description: 'Draft ingredient IDs not present in the matched cocktail'),
        ])),
        new OAT\Property(property: 'suggested_ingredients', type: 'array', items: new OAT\Items(type: 'object', properties: [
            new OAT\Property(property: 'ingredient_id', type: 'integer', example: 12),
            new OAT\Property(property: 'name', type: 'string', example: 'Angostura Bitters'),
            new OAT\Property(property: 'score', type: 'number', format: 'float', example: 1.51),
            new OAT\Property(property: 'typical_amount', type: 'number', format: 'float', nullable: true, example: 15.0),
            new OAT\Property(property: 'typical_units', type: 'string', nullable: true, example: 'ml'),
            new OAT\Property(property: 'root_category_id', type: 'integer', nullable: true),
            new OAT\Property(property: 'root_category_name', type: 'string', nullable: true, example: 'Bitters'),
            new OAT\Property(property: 'in_bar_shelf', type: 'boolean'),
        ])),
    ],
    required: ['metrics', 'similar_cocktails', 'suggested_ingredients'],
)]
class CocktailWorkshopAnalysisResource extends JsonResource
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
        \assert($this->resource instanceof WorkshopAnalysisResult);

        return [
            'metrics' => [
                'abv' => $this->resource->metrics->abv?->toFloat(),
                'volume_ml' => $this->resource->metrics->volumeMl->toMl(),
                'diluted_volume_ml' => $this->resource->metrics->dilutedVolumeMl->toMl(),
                'alcohol_units' => $this->resource->metrics->alcoholUnits,
                'calories' => $this->resource->metrics->calories,
                'ratio_bar' => array_map(static fn (WorkshopRatioEntry $entry): array => [
                    'ingredient_id' => $entry->ingredientId,
                    'name' => $entry->name,
                    'color' => $entry->color?->toHexString(),
                    'volume_ml' => $entry->volumeMl->toMl(),
                    'percentage' => $entry->percentage,
                ], $this->resource->metrics->ratioBar),
                'trace_ingredients' => array_map(static fn (WorkshopTraceIngredient $trace): array => [
                    'ingredient_id' => $trace->ingredientId,
                    'name' => $trace->name,
                    'amount' => $trace->amountWithUnits->amountMin,
                    'units' => $trace->amountWithUnits->units->value,
                ], $this->resource->metrics->traceIngredients),
                'glass_fit' => $this->resource->metrics->glassFit === null ? null : [
                    'glass_volume_ml' => $this->resource->metrics->glassFit->glassVolumeMl->toMl(),
                    'diluted_volume_ml' => $this->resource->metrics->glassFit->dilutedVolumeMl->toMl(),
                    'fill_percentage' => $this->resource->metrics->glassFit->fillPercentage,
                    'status' => $this->resource->metrics->glassFit->status,
                ],
                'taste_descriptors' => $this->resource->metrics->tasteDescriptors,
                'missing_from_shelf_ingredient_ids' => $this->resource->metrics->missingFromShelfIngredientIds,
            ],
            'similar_cocktails' => array_map(static fn (SimilarCocktailMatch $match): array => [
                'cocktail_id' => $match->cocktailId,
                'name' => $match->name,
                'score' => $match->score,
                'shared_ingredient_ids' => $match->sharedIngredientIds,
                'missing_from_draft' => $match->missingFromDraft,
                'extra_in_draft' => $match->extraInDraft,
            ], $this->resource->similarCocktails),
            'suggested_ingredients' => array_map(static fn (SuggestedIngredient $suggestion): array => [
                'ingredient_id' => $suggestion->ingredientId,
                'name' => $suggestion->name,
                'score' => $suggestion->score,
                'typical_amount' => $suggestion->typicalAmountWithUnits?->amountMin,
                'typical_units' => $suggestion->typicalAmountWithUnits?->units->value,
                'root_category_id' => $suggestion->rootCategoryId,
                'root_category_name' => $suggestion->rootCategoryName,
                'in_bar_shelf' => $suggestion->inBarShelf,
            ], $this->resource->suggestedIngredients),
        ];
    }
}
