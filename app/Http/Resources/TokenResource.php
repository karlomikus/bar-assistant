<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Laravel\Sanctum\NewAccessToken
 */
#[OA\Schema(
    schema: 'Token',
    description: 'Auth token resource',
    properties: [
        new OA\Property(property: 'token', schema: new OA\Schema(example: '1|dvWHLWuZbmWWFbjaUDla393Q9jK5Ou9ujWYPcvII', type: 'string', description: 'Access token')),
    ],
    required: ['token'],
)]
class TokenResource extends JsonResource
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
            'token' => $this->plainTextToken,
        ];
    }
}
