<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Services\Auth\OauthProvider;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\ValueObjects\SSOProvider
 */
#[OA\Schema(
    schema: 'SSOProvider',
    description: 'SSO Provider information',
    properties: [
        new OA\Property(property: 'name', schema: new OA\Schema(ref: OauthProvider::class)),
        new OA\Property(property: 'display_name', schema: new OA\Schema(type: 'string', example: 'GitHub')),
        new OA\Property(property: 'enabled', schema: new OA\Schema(description: 'Whether the provider is configured and enabled by server', type: 'boolean', example: true)),
    ],
    required: ['name', 'display_name', 'enabled'],
)]
class SSOProviderResource extends JsonResource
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
            'name' => $this->provider->value,
            'display_name' => $this->provider->getPrettyName(),
            'enabled' => $this->isEnabled,
        ];
    }
}
