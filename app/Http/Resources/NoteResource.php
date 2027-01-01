<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Note
 */
#[OA\Schema(
    schema: 'Note',
    description: 'Note resource',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1, description: 'Note ID'),
        'note' => new OA\Schema(type: 'string', example: 'Note text', description: 'Note text'),
        'user_id' => new OA\Schema(type: 'integer', example: 1, description: 'User ID'),
        'created_at' => new OA\Schema(type: 'string', format: 'date-time', example: '2022-01-01T00:00:00+00:00', description: 'Creation date and time'),
    ],
    required: [
        'id',
        'note',
        'user_id',
        'created_at',
    ],
)]
class NoteResource extends JsonResource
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
            'note' => $this->note,
            'user_id' => $this->user_id,
            'created_at' => $this->created_at->toAtomString(),
        ];
    }
}
