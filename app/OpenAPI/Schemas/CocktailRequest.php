<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['name', 'instructions'])]
readonly class CocktailRequest
{
    /**
     * @param array<string> $tags
     * @param array<CocktailIngredientRequest> $ingredients
     * @param array<int> $images
     * @param array<int> $utensils
     */
    public function __construct(
        #[OA\Property(schema: new OA\Schema(example: 'Cocktail name'))]
        public string $name,
        #[OA\Property(schema: new OA\Schema(example: 'Step by step instructions'))]
        public string $instructions,
        public int $userId,
        public int $barId,
        #[OA\Property(schema: new OA\Schema(example: 'Cocktail description'))]
        public ?string $description = null,
        #[OA\Property(schema: new OA\Schema(example: 'Source of the recipe'))]
        public ?string $source = null,
        #[OA\Property(schema: new OA\Schema(example: 'Garnish'))]
        public ?string $garnish = null,
        #[OA\Property(property: 'glass_id', schema: new OA\Schema(example: 1))]
        public ?int $glassId = null,
        #[OA\Property(property: 'method_id', schema: new OA\Schema(example: 1))]
        public ?int $methodId = null,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(type: 'string')))]
        public array $tags = [],
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: CocktailIngredientRequest::class)))]
        public array $ingredients = [],
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(type: 'integer'), description: 'List of existing image ids'))]
        public array $images = [],
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(type: 'integer'), description: 'List of existing utensil ids'))]
        public array $utensils = [],
        #[OA\Property(property: 'parent_cocktail_id', schema: new OA\Schema(example: 1))]
        public ?int $parentCocktailId = null,
        #[OA\Property(property: 'year', schema: new OA\Schema(example: 2023))]
        public ?int $year = null,
        #[OA\Property(property: 'author', schema: new OA\Schema(example: 'Jerry Thomas'))]
        public ?string $author = null,
        #[OA\Property(property: 'origin_bar', schema: new OA\Schema(example: 'American Bar, London'))]
        public ?string $originBar = null,
    ) {
    }

    public static function fromIlluminateRequest(Request $request, ?int $barId = null): self
    {
        /** @var array<mixed> */
        $formIngredients = $request->post('ingredients', []);

        $ingredients = [];
        foreach ($formIngredients as $formIngredient) {
            $ingredients[] = CocktailIngredientRequest::fromArray($formIngredient);
        }

        /** @var array<mixed> $formTags */
        $formTags = $request->input('tags', []);
        $tags = [];
        foreach ($formTags as $formTag) {
            if (!is_string($formTag) || trim($formTag) === '') {
                continue;
            }

            $tags[] = $formTag;
        }

        return new self(
            $request->input('name'),
            $request->input('instructions'),
            $request->user()->id,
            $barId ?? (int) bar()->id,
            $request->input('description'),
            $request->input('source'),
            $request->input('garnish'),
            $request->filled('glass_id') ? $request->integer('glass_id') : null,
            $request->filled('cocktail_method_id') ? $request->integer('cocktail_method_id') : null,
            $tags,
            $ingredients,
            $request->input('images', []),
            $request->input('utensils', []),
            $request->filled('parent_cocktail_id') ? $request->integer('parent_cocktail_id') : null,
            $request->filled('year') ? $request->integer('year') : null,
            $request->has('author') ? $request->string('author')->value() : null,
            $request->has('origin_bar') ? $request->string('origin_bar')->value() : null,
        );
    }
}
