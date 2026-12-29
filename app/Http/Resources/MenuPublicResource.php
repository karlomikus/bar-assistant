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
        new OA\Property(property: 'bar', schema: new OA\Schema(type: 'object', description: 'Bar information', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Bar name')),
            new OA\Property(property: 'is_public', schema: new OA\Schema(type: 'boolean', example: true, description: 'Whether the bar is publicly accessible')),
            new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'bar-slug')),
            new OA\Property(property: 'subtitle', schema: new OA\Schema(type: 'string', example: 'Bar subtitle', nullable: true)),
            new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', example: 'Bar description', nullable: true)),
            new OA\Property(property: 'images', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), description: 'Bar images (like bar logo)', example: [
                'https://example.com/image1.jpg',
                'https://example.com/image2.jpg',
            ])),
        ], required: ['name', 'is_public', 'slug', 'subtitle', 'description'])),
        new OA\Property(property: 'updated_at', schema: new OA\Schema(format: 'date-time', type: 'string', description: 'Last update date', nullable: true)),
        new OA\Property(
            property: 'categories',
            schema: new OA\Schema(type: 'array', description: 'List of menu categories', items: new OA\Schema\Items(type: 'object', properties: [
                new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Category name')),
                new OA\Property(
                    property: 'items',
                    schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
                        new OA\Property(property: 'in_bar_shelf', schema: new OA\Schema(type: 'boolean', example: false)),
                        new OA\Property(property: 'type', schema: new OA\Schema(ref: MenuItemTypeEnum::class)),
                        new OA\Property(property: 'sort', schema: new OA\Schema(type: 'integer', example: 1)),
                        new OA\Property(property: 'price', schema: new OA\Schema(ref: PriceResource::class)),
                        new OA\Property(property: 'public_id', schema: new OA\Schema(type: 'string', example: '01ARZ3NDEKTSV4RRFFQ69G5FAV', nullable: true)),
                        new OA\Property(property: 'slug', schema: new OA\Schema(type: 'string', example: 'cocktail-slug', nullable: true)),
                        new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', example: 'Cocktail name')),
                        new OA\Property(property: 'description', schema: new OA\Schema(type: 'string', nullable: true)),
                        new OA\Property(property: 'image', schema: new OA\Schema(type: 'string', nullable: true, description: 'Image URL')),
                    ], required: ['in_bar_shelf', 'type', 'sort', 'price', 'public_id', 'name', 'description']))
                ),
                ], required: ['name', 'items'])),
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
                    'description' => $menuItem->description,
                    'public_id' => $menuItem->publicId,
                    'slug' => $menuItem->slug,
                    'image' => $menuItem->image,
                ])->toArray(),
            ])->values()
        ];
    }
}
