<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\BarMembership
 */
#[OA\Schema(
    schema: 'BarMembership',
    description: 'Represents a bar membership',
    properties: [
        new OA\Property(property: 'user_id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the user')),
        new OA\Property(property: 'user_name', schema: new OA\Schema(type: 'string', example: 'Bartender', description: 'The name of the user')),
        new OA\Property(property: 'bar_id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the bar')),
        new OA\Property(property: 'user_role_id', schema: new OA\Schema(type: 'integer', example: 1, description: 'The ID of the role')),
    ],
    required: ['user_id', 'user_name', 'bar_id', 'user_role_id']
)]
class BarMembershipResource extends JsonResource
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
            'user_id' => $this->user->id,
            'user_name' => $this->user->name,
            'bar_id' => $this->bar_id,
            'user_role_id' => $this->user_role_id,
        ];
    }
}
