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
        'type' => OA\Type::String,
        'paddle_id' => OA\Type::String,
        'status' => OA\Type::String,
        'created_at' => OA\Format::DateTime,
        'updated_at' => OA\Format::DateTime,
        'paused_at' => OA\Format::DateTime,
        'ends_at' => OA\Format::DateTime,
        'past_due' => OA\Type::Boolean,
        'is_recurring' => OA\Type::Boolean,
        'next_billed_at' => new OA\Schema(type: 'object', properties: [
            'currency' => OA\Type::String,
            'amount' => OA\Type::String,
            'date' => OA\Format::DateTime,
        ], required: ['currency', 'amount', 'date'], nullable: true),
        'update_payment_url' => OA\Format::Uri,
        'cancel_url' => OA\Format::Uri,
        'transactions' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
            'total' => OA\Type::String,
            'tax' => OA\Type::String,
            'currency' => OA\Type::String,
            'status' => OA\Type::String,
            'invoice_number' => OA\Type::String,
            'url' => OA\Format::Uri,
            'billed_at' => OA\Format::DateTime,
            'created_at' => OA\Format::DateTime,
            'updated_at' => new OA\Schema(type: 'string', format: 'date-time', nullable: true),
        ], required: ['total', 'tax', 'currency', 'status', 'invoice_number', 'url', 'billed_at', 'created_at', 'updated_at'])),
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
