<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\PersonalAccessToken
 */
#[OA\Schema(
    schema: 'PersonalAccessToken',
    description: 'Personal Access Token',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1),
        'name' => new OA\Schema(type: 'string', example: 'user_generated'),
        'abilities' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), example: ['cocktails.read', 'cocktails.write', 'ingredients.read', 'ingredients.write']),
        'last_used_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-05-14T21:23:40.000000Z'),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-05-14T21:23:40.000000Z'),
        'expires_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2023-05-14T21:23:40.000000Z'),
    ],
    required: ['id', 'name', 'abilities', 'last_used_at', 'created_at', 'expires_at'],
)]
class PATResource extends JsonResource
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
            'abilities' => $this->abilities,
            'last_used_at' => $this->last_used_at,
            'created_at' => $this->created_at,
            'expires_at' => $this->expires_at,
        ];
    }
}
