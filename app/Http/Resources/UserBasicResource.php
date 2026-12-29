<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\User
 */
#[OA\Schema(
    schema: 'UserBasic',
    description: 'Represents a user with basic information',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the user')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Bartender', description: 'The name of the user')),
    ],
    required: ['id', 'name']
)]
class UserBasicResource extends JsonResource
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
        ];
    }
}
