<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\OpenAPI\Schemas\ProfileSettings;

/**
 * @mixin \Kami\Cocktail\Models\User
 */
#[OA\Schema(
    schema: 'Profile',
    description: 'User profile resource',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1)),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Floral')),
        new OA\Property(property: 'email', schema: new OA\Schema(type: 'string', format: 'email', example: 'example@example.com', description: 'User email')),
        new OA\Property(property: 'is_subscribed', schema: new OA\Schema(type: 'boolean', example: true, description: 'Is user subscribed')),
        new OA\Property(property: 'memberships', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: BarMembershipResource::class), description: 'User memberships')),
        new OA\Property(property: 'oauth_credentials', schema: new OA\Schema(type: 'array', description: 'OAuth credentials', items: new OA\Schema\Items(ref: OauthCredentialResource::class))),
        new OA\Property(property: 'settings', schema: new OA\Schema(ref: ProfileSettings::class, nullable: true)),
    ],
    required: ['id', 'name', 'email', 'is_subscribed', 'memberships', 'oauth_credentials', 'settings']
)]
class ProfileResource extends JsonResource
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
            'email' => $this->email,
            'is_subscribed' => $this->hasActiveSubscription(),
            'memberships' => BarMembershipResource::collection($this->memberships),
            'oauth_credentials' => OauthCredentialResource::collection($this->oauthCredentials),
            'settings' => $this->settings?->toArray(),
        ];
    }
}
