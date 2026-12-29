<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\CocktailReview;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CocktailReview
 */
#[OA\Schema(
    schema: 'Review',
    description: 'Review resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Review ID')),
        new OA\Property(property: 'content', schema: new OA\Schema(type: 'string', example: 'A great cocktail.', description: 'Review text content')),
        new OA\Property(property: 'rating', schema: new OA\Schema(type: 'number', nullable: true, example: 4.5, description: 'Author current rating for the cocktail, joined live from ratings')),
        new OA\Property(property: 'author', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Author user ID')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'John Doe', description: 'Author display name')),
        ])),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time', example: '2022-01-01T00:00:00+00:00', description: 'Creation date and time')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true, example: '2022-01-02T00:00:00+00:00', description: 'Last update date and time')),
    ],
    required: [
        'id',
        'content',
        'rating',
        'author',
        'created_at',
        'updated_at',
    ],
)]
class ReviewResource extends JsonResource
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
            'content' => $this->content,
            'rating' => $this->rating,
            'author' => new UserBasicResource($this->barMembership->user),
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];
    }
}
