<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\OauthCredential
 */
#[OA\Schema(
    schema: 'OauthCredential',
    description: 'OAuth Credential information',
    properties: [
        new OA\Property(property: 'provider', schema: new OA\Schema(ref: SSOProviderResource::class)),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
    ],
    required: ['provider', 'created_at', 'updated_at'],
)]
class OauthCredentialResource extends JsonResource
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
            'provider' => new SSOProviderResource($this->getAsSSOProvider()),
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString(),
        ];
    }
}
