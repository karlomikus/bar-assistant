<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Spec as OA;
use Kami\Cocktail\Models\Image;
use Kami\Cocktail\Models\ValueObjects\MenuItem;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Models\Enums\MenuItemTypeEnum;

/**
 * @mixin \Kami\Cocktail\Models\Menu
 */
#[OA\Schema(
    schema: 'MenuPublic',
    description: 'Menu resource',
    properties: [
        'bar' => new OA\Schema(type: 'object', description: 'Bar information', properties: [
            'name' => new OA\Schema(type: 'string', example: 'Bar name'),
            'is_public' => new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar is publicly accessible'),
            'slug' => new OA\Schema(type: 'string', example: 'bar-slug'),
            'subtitle' => new OA\Schema(type: 'string', example: 'Bar subtitle', nullable: true),
            'description' => new OA\Schema(type: 'string', example: 'Bar description', nullable: true),
            'images' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), description: 'Bar images (like bar logo)', example: [
                'https://example.com/image1.jpg',
                'https://example.com/image2.jpg',
            ]),
        ], required: ['name', 'is_public', 'slug', 'subtitle', 'description']),
        'updated_at' => new OA\Schema(format: 'date-time', type: 'string', description: 'Last update date', nullable: true),
        'categories' => new OA\Schema(type: 'array', description: 'List of menu categories', items: new OA\Schema\Items(type: 'object', properties: [
            'name' => new OA\Schema(type: 'string', example: 'Category name'),
            'items' => new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
                'in_bar_shelf' => new OA\Schema(type: 'boolean', example: false),
                'type' => new OA\Schema(ref: MenuItemTypeEnum::class),
                'sort' => new OA\Schema(type: 'integer', example: 1),
                'price' => new OA\Schema(ref: PriceResource::class),
                'public_id' => new OA\Schema(type: 'string', example: '01ARZ3NDEKTSV4RRFFQ69G5FAV', nullable: true),
                'slug' => new OA\Schema(type: 'string', example: 'cocktail-slug', nullable: true),
                'name' => new OA\Schema(type: 'string', example: 'Cocktail name'),
                'description' => new OA\Schema(type: 'string', nullable: true),
                'image' => new OA\Schema(type: 'string', nullable: true, description: 'Image URL'),
            ], required: ['in_bar_shelf', 'type', 'sort', 'price', 'public_id', 'name', 'description'])),
            ], required: ['name', 'items'])),
    ],
    required: ['bar', 'updated_at', 'categories']
)]
class MenuPublicResource extends JsonResource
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
            'bar' => [
                'name' => $this->bar->name,
                'is_public' => $this->bar->isPublic(),
                'slug' => $this->bar->slug,
                'subtitle' => $this->bar->subtitle,
                'description' => $this->bar->description,
                'images' => $this->when(
                    $this->bar->relationLoaded('images'),
                    fn () => $this->bar->images->map(fn (Image $image) => $image->getImageUrl())->toArray(),
                ),
            ],
            'updated_at' => $this->updated_at?->toAtomString(),
            'categories' => $this->categories
                ->filter(fn ($category) => $category->is_enabled)
                ->map(fn ($category) => [
                'sort' => $category->sort,
                'name' => $category->name,
                'items' => $category->getMenuItems(true)->map(static fn (MenuItem $menuItem): array => [
                    'type' => $menuItem->type->value,
                    'sort' => $menuItem->sort,
                    'price' => new PriceResource($menuItem->price),
                    'name' => $menuItem->name,
                    'description' => $menuItem->description,
                    'public_id' => $menuItem->publicId,
                    'slug' => $menuItem->slug,
                    'image' => $menuItem->image,
                ])->toArray(),
            ])->values()
        ];
    }
}
