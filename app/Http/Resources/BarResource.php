<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\Enums\BarStatusEnum;
use Kami\Cocktail\OpenAPI\Schemas\BarSettings;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \Kami\Cocktail\Models\Bar
 */
#[OA\Schema(
    schema: 'Bar',
    description: 'Details about a bar',
    properties: [
        new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer', example: 1, description: 'Unique number that can be used to reference a specific bar.')),
        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'bar-name-1', description: 'Unique string that can be used to reference a specific bar.')),
        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Bar name', description: 'Name of the bar')),
        new OA\Property(property: 'subtitle', schema: new OA\Schema(type: 'string', nullable: true, example: 'A short subtitle of a bar', description: 'Optional short quip about the bar')),
        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true, example: 'Bar description', description: 'Description of the bar')),
        new OA\Property(property: 'invite_code', schema: new OA\Schema(type: 'string', nullable: true, example: '01H8S3VH2HTEB3D893AW8NTBBC', description: 'Random code used to invite people to the bar')),
        new OA\Property(property: 'status', schema: new OA\Schema(ref: BarStatusEnum::class, example: 'active', description: 'Current status of the bar')),
        new OA\Property(property: 'settings', schema: new OA\Schema(ref: BarSettings::class, description: 'Settings for the bar')),
        new OA\Property(property: 'search_host', schema: new OA\Schema(type: 'string', nullable: true, example: 'my.test.com', description: "Host URL used to access the bar's search engine")),
        new OA\Property(property: 'catalog_version', schema: new OA\Schema(type: 'string', nullable: true, example: '2026.08.21', description: "Version of the starter media catalog the bar was last synced with")),
        new OA\Property(property: 'search_token', schema: new OA\Schema(type: 'string', nullable: true, example: null, description: "Auth token used to access the bar's search engine")),
        new OA\Property(property: 'created_at', schema: new OA\Schema(type: 'string', format: 'date-time', description: "Date and time when the bar was created")),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(type: 'string', format: 'date-time', nullable: true, description: "Date and time when the bar was last updated")),
        new OA\Property(property: 'created_user', schema: new OA\Schema(ref: UserBasicResource::class, description: "User who created the bar")),
        new OA\Property(property: 'updated_user', schema: new OA\Schema(nullable: true, ref: UserBasicResource::class, description: "User who last updated the bar")),
        new OA\Property(property: 'access', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'role_id', schema: new OA\Schema(type: 'integer', example: 1)),
            new OA\Property(property: 'can_edit', schema: new OA\Schema(type: 'boolean', example: true)),
            new OA\Property(property: 'can_delete', schema: new OA\Schema(type: 'boolean', example: true)),
            new OA\Property(property: 'can_activate', schema: new OA\Schema(type: 'boolean', example: true)),
            new OA\Property(property: 'can_deactivate', schema: new OA\Schema(type: 'boolean', example: true)),
        ], description: 'User access rights for the bar', required: [
            'role_id',
            'can_edit',
            'can_delete',
            'can_activate',
            'can_deactivate',
        ])),
        new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: ImageResource::class), description: 'Images associated with the bar')),
        new OA\Property(property: 'is_public', schema: new OA\Schema(type: 'boolean', default: false, example: true)),
    ],
    required: [
        'id',
        'slug',
        'name',
        'subtitle',
        'description',
        'invite_code',
        'status',
        'settings',
        'search_host',
        'search_token',
        'catalog_version',
        'created_at',
        'updated_at',
        'access',
        'is_public',
    ]
)]
class BarResource extends JsonResource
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
        $settings = is_array($this->settings) ? $this->settings : [];
        $settings['standard_drink_region'] ??= 'uk';

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'subtitle' => $this->subtitle,
            'description' => $this->description,
            'invite_code' => $this->invite_code,
            'status' => $this->getStatus()->value,
            'settings' => $settings,
            'search_host' => config('scout.driver') === 'meilisearch' ? config('scout.meilisearch.host') : null,
            'catalog_version' => $this->catalog_version,
            'search_token' => $this->search_token,
            'created_at' => $this->created_at->toAtomString(),
            'updated_at' => $this->updated_at?->toAtomString() ?? null,
            'created_user' => new UserBasicResource($this->whenLoaded('createdUser')),
            'updated_user' => new UserBasicResource($this->whenLoaded('updatedUser')),
            'access' => [
                'role_id' => $this->memberships->where('user_id', $request->user()->id)->first()->user_role_id,
                'can_edit' => $request->user()->can('edit', $this->resource),
                'can_delete' => $request->user()->can('delete', $this->resource),
                'can_activate' => $request->user()->can('activate', $this->resource),
                'can_deactivate' => $request->user()->can('deactivate', $this->resource),
            ],
            'images' => $this->when(
                $this->relationLoaded('images'),
                fn () => ImageResource::collection($this->images)
            ),
            'is_public' => $this->is_public,
        ];
    }
}
