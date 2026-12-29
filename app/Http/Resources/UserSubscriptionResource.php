<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\User
 */
#[OA\Schema(
    schema: 'UserSubscription',
    description: 'User subscription resource',
    properties: [
        new OA\Property(property: 'prices', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'))),
        new OA\Property(property: 'customer', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'paddle_id', schema: new OA\Schema(type: 'string', nullable: true)),
            new OA\Property(property: 'paddle_email', schema: new OA\Schema(type: 'string', nullable: true)),
            new OA\Property(property: 'paddle_name', schema: new OA\Schema(type: 'string', nullable: true)),
        ], required: ['paddle_id', 'paddle_email', 'paddle_name'])),
        new OA\Property(property: 'subscription', schema: new OA\Schema(ref: SubscriptionResource::class, nullable: true)),
    ],
    required: ['prices', 'customer', 'subscription']
)]
class UserSubscriptionResource extends JsonResource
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
        $customer = $this->customer;
        $subscription = $this->subscription();

        return [
            'prices' => config('bar-assistant.prices'),
            'customer' => [
                'paddle_id' => $customer->paddle_id ?? null,
                'paddle_email' => $this->paddleEmail(),
                'paddle_name' => $this->paddleName(),
            ],
            'subscription' => $subscription ? new SubscriptionResource($subscription) : null,
        ];
    }
}
