<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\BarMembership
 */
#[OA\Schema(
    schema: 'User',
    description: 'Represents a user in current bar',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1, description: 'User ID'),
        'name' => new OA\Schema(type: 'string', example: 'Bartender', description: 'User name'),
        'email' => new OA\Schema(type: 'string', example: 'test@email.com', description: 'User email'),
        'is_subscribed' => new OA\Schema(type: 'boolean', example: true, description: 'Subscription status'),
        'role' => new OA\Schema(type: 'object', properties: [
            'id' => new OA\Schema(type: 'integer', nullable: true, example: 1, description: 'Role ID'),
            'name' => new OA\Schema(type: 'string', nullable: true, example: 'Admin', description: 'Role name'),
        ], required: [
            'id',
            'name',
        ]),
    ],
    required: [
        'id',
        'name',
        'email',
        'is_subscribed',
        'role',
    ],
)]
class MemberResource extends JsonResource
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
            'id' => $this->user->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'is_subscribed' => $this->user->hasActiveSubscription(),
            'role' => [
                'id' => $this->role->id,
                'name' => $this->role->name,
            ],
        ];
    }
}
