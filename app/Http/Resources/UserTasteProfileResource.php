<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \BarAssistant\Application\Recommendation\DTO\UserTasteProfileDTO
 */
#[OA\Schema(
    schema: 'UserTasteProfile',
    description: 'Represents a user taste profile with favorite and negative tags, and favorite ingredients',
    properties: [
        'favorite_tags' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['name', 'weight'], properties: [
            'name' => new OA\Schema(type: 'string', example: 'Tropical'),
            'weight' => new OA\Schema(type: 'number', format: 'float', example: 1.0),
        ])),
        'disliked_tags' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['name', 'weight'], properties: [
            'name' => new OA\Schema(type: 'string', example: 'Tropical'),
            'weight' => new OA\Schema(type: 'number', format: 'float', example: 1.0),
        ])),
        'abv_distribution' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['bucket', 'count', 'ratio'], properties: [
            'bucket' => new OA\Schema(type: 'string', enum: ['low', 'medium', 'high'], example: 'medium', description: 'low: 0–10%, medium: >10–20%, high: >20%'),
            'count' => new OA\Schema(type: 'integer', example: 4),
            'ratio' => new OA\Schema(type: 'number', format: 'float', example: 0.5714),
        ])),
        'average_abv' => new OA\Schema(type: 'number', format: 'float', nullable: true, example: 18.5, description: 'Average ABV of preferred cocktails; null when no preference data exists'),
    ],
    required: ['favorite_tags', 'negative_tags', 'favorite_ingredients', 'average_abv', 'abv_distribution']
)]
class UserTasteProfileResource extends JsonResource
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
            'favorite_tags' => array_map(fn ($tag) => ['name' => $tag['name'], 'weight' => $tag['count']], $this->favoriteCocktailTags),
            'disliked_tags' => array_map(fn ($tag) => ['name' => $tag['name'], 'weight' => $tag['count']], $this->dislikedCocktailTags),
            'abv_distribution' => $this->abvDistribution,
            'average_abv' => $this->averageAbv,
        ];
    }
}
