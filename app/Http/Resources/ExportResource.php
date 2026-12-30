<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Export
 */
#[OA\Schema(
    schema: 'Export',
    description: 'Export resource',
    properties: [
        'id' => new OA\Schema(type: 'integer', example: 1),
        'filename' => new OA\Schema(type: 'string', example: 'cocktails.csv'),
        'created_at' => OA\Format::DateTime,
        'bar_name' => new OA\Schema(type: 'string', example: 'Bar name'),
        'is_done' => new OA\Schema(type: 'boolean', example: true),
    ],
)]
class ExportResource extends JsonResource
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
            'filename' => $this->filename,
            'created_at' => $this->created_at,
            'bar_name' => $this->bar->name ?? 'Unknown bar',
            'is_done' => (bool) $this->is_done,
        ];
    }
}
