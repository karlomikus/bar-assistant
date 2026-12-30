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
        'id' => new OA\Schema(type: 'integer', example: 1),
        'name' => new OA\Schema(type: 'string', example: 'Floral'),
        'email' => new OA\Schema(type: 'string', format: 'email', example: 'example@example.com', description: 'User email'),
        'is_subscribed' => new OA\Schema(type: 'boolean', example: true, description: 'Is user subscribed'),
        'memberships' => new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: BarMembershipResource::class), description: 'User memberships'),
        'oauth_credentials' => new OA\Schema(type: 'array', description: 'OAuth credentials', items: new OA\Schema\Items(ref: OauthCredentialResource::class)),
        'settings' => new OA\Schema(ref: ProfileSettings::class, nullable: true),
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
