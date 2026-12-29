<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Laravel\Paddle\Transaction;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Laravel\Paddle\Subscription
 */
#[OA\Schema(
    schema: 'Subscription',
    description: 'Subscription resource',
    properties: [
        new OA\Property(property: 'type', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'paddle_id', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'status', schema: new OA\Schema(type: 'string')),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'paused_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'ends_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
        new OA\Property(property: 'past_due', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'is_recurring', schema: new OA\Schema(type: 'boolean')),
        new OA\Property(property: 'next_billed_at', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'currency', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'amount', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'date', schema: new OA\Schema(type: 'string', format: 'date-time')),
        ], required: ['currency', 'amount', 'date'], nullable: true)),
        new OA\Property(property: 'update_payment_url', schema: new OA\Schema(type: 'string', format: 'uri')),
        new OA\Property(property: 'cancel_url', schema: new OA\Schema(type: 'string', format: 'uri')),
        new OA\Property(property: 'transactions', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            new OA\Property(property: 'total', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'tax', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'currency', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'status', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'invoice_number', schema: new OA\Schema(type: 'string')),
            new OA\Property(property: 'url', schema: new OA\Schema(type: 'string', format: 'uri')),
            new OA\Property(property: 'billed_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
            new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time')),
            new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true)),
        ], required: ['total', 'tax', 'currency', 'status', 'invoice_number', 'url', 'billed_at', 'created_at', 'updated_at']))),
    ],
    required: ['type', 'paddle_id', 'status', 'created_at', 'updated_at', 'paused_at', 'ends_at', 'past_due', 'is_recurring', 'next_billed_at', 'update_payment_url', 'cancel_url'],
)]
class SubscriptionResource extends JsonResource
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
            'type' => $this->type,
            'paddle_id' => $this->paddle_id,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'paused_at' => $this->paused_at,
            'ends_at' => $this->ends_at,
            'past_due' => $this->pastDue(),
            'is_recurring' => $this->recurring(),
            'next_billed_at' => $this->nextPayment(),
            'update_payment_url' => $this->paymentMethodUpdateUrl(),
            'cancel_url' => $this->cancelUrl(),
            'transactions' => $this->transactions->map(function ($model): array {
                /** @var Transaction */
                $tx = $model;

                $invoiceUrl = null;
                try {
                    $invoiceUrl = $tx->invoicePdf();
                } catch (\Throwable) {
                }

                return [
                    'total' => $tx->total,
                    'tax' => $tx->tax,
                    'currency' => $tx->currency,
                    'status' => $tx->status,
                    'invoice_number' => $tx->invoice_number,
                    'url' => $invoiceUrl,
                    'billed_at' => $tx->billed_at,
                    'created_at' => $tx->created_at,
                    'updated_at' => $tx->updated_at,
                ];
            })
        ];
    }
}
