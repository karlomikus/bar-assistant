<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Resources;

use OpenApi\Attributes as OAT;
use Kami\Cocktail\Models\Image;
use Kami\Cocktail\Models\ValueObjects\MenuItem;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Models\Enums\MenuItemTypeEnum;

/**
 * @mixin \Kami\Cocktail\Models\Menu
 */
#[OAT\Schema(
    schema: 'MenuPublic',
    description: 'Menu resource',
    properties: [
        new OAT\Property(property: 'bar', type: 'object', description: 'Bar information', properties: [
            new OAT\Property(property: 'name', type: 'string', example: 'Bar name'),
            new OAT\Property(property: 'is_public', type: 'boolean', example: true, description: 'Whether the bar is publicly accessible'),
            new OAT\Property(property: 'slug', type: 'string', example: 'bar-slug'),
            new OAT\Property(property: 'subtitle', type: 'string', example: 'Bar subtitle', nullable: true),
            new OAT\Property(property: 'description', type: 'string', example: 'Bar description', nullable: true),
            new OAT\Property(property: 'images', type: 'array', items: new OAT\Items(type: 'string'), description: 'Bar images (like bar logo)', example: [
                'https://example.com/image1.jpg',
                'https://example.com/image2.jpg',
            ]),
        ], required: ['name', 'is_public', 'slug', 'subtitle', 'description']),
        new OAT\Property(property: 'updated_at', format: 'date-time', type: 'string', description: 'Last update date', nullable: true),
        new OAT\Property(
            property: 'categories',
            type: 'array',
            description: 'List of menu categories',
            items: new OAT\Items(type: 'object', properties: [
                new OAT\Property(property: 'name', type: 'string', example: 'Category name'),
                new OAT\Property(
                    property: 'items',
                    type: 'array',
                    items: new OAT\Items(type: 'object', properties: [
                        new OAT\Property(property: 'in_bar_shelf', type: 'boolean', example: false),
                        new OAT\Property(property: 'type', type: MenuItemTypeEnum::class),
                        new OAT\Property(property: 'sort', type: 'integer', example: 1),
                        new OAT\Property(property: 'price', type: PriceResource::class),
                        new OAT\Property(property: 'public_id', type: 'string', example: '01ARZ3NDEKTSV4RRFFQ69G5FAV', nullable: true),
                        new OAT\Property(property: 'slug', type: 'string', example: 'cocktail-slug', nullable: true),
                        new OAT\Property(property: 'name', type: 'string', example: 'Cocktail name'),
                        new OAT\Property(property: 'name_zh', type: ['string', 'null']),
                        new OAT\Property(property: 'description_zh', type: ['string', 'null']),
                        new OAT\Property(property: 'description', type: 'string', nullable: true),
                        new OAT\Property(property: 'image', type: 'string', nullable: true, description: 'Image URL'),
                    ], required: ['in_bar_shelf', 'type', 'sort', 'price', 'public_id', 'name', 'description'])
                ),
                ], required: ['name', 'items']),
        ),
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
                    'name_zh' => $menuItem->nameZh,
                    'description_zh' => $menuItem->descriptionZh,
                    'description' => $menuItem->description,
                    'public_id' => $menuItem->publicId,
                    'slug' => $menuItem->slug,
                    'image' => $menuItem->image,
                ])->toArray(),
            ])->values()
        ];
    }
}
