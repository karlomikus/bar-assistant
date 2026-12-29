<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['is_enabled', 'categories'])]
class MenuRequest
{
    /**
     * @param array<MenuCategoryRequest> $categories
     */
    public function __construct(
        #[OA\Property(property: 'is_enabled')]
        public bool $isEnabled = false,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: MenuCategoryRequest::class)))]
        public array $categories = [],
    ) {
    }

    public static function fromIlluminateRequest(Request $request): self
    {
        /** @var array<mixed> */
        $formItems = $request->post('categories', []);

        $categories = [];
        foreach ($formItems as $formCategory) {
            $categories[] = MenuCategoryRequest::fromArray($formCategory);
        }

        return new self(
            isEnabled: $request->boolean('is_enabled', false),
            categories: $categories,
        );
    }
}
