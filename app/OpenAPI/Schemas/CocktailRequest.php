<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use Illuminate\Http\Request;
use OpenApi\Attributes as OAT;
use Kami\Cocktail\Knowledge\PreparationStep;

#[OAT\Schema(required: ['name', 'instructions'])]
readonly class CocktailRequest
{
    /**
     * @param array<string> $tags
     * @param array<CocktailIngredientRequest> $ingredients
     * @param array<int> $images
     * @param array<int> $utensils
     * @param list<array<string,mixed>>|null $preparationSteps
     */
    public function __construct(
        #[OAT\Property(example: 'Cocktail name')]
        public string $name,
        #[OAT\Property(example: 'Step by step instructions')]
        public string $instructions,
        public int $userId,
        public int $barId,
        #[OAT\Property(example: 'Cocktail description')]
        public ?string $description = null,
        #[OAT\Property(example: 'Source of the recipe')]
        public ?string $source = null,
        #[OAT\Property(example: 'Garnish')]
        public ?string $garnish = null,
        #[OAT\Property(example: 1, property: 'glass_id')]
        public ?int $glassId = null,
        #[OAT\Property(example: 1, property: 'cocktail_method_id')]
        public ?int $methodId = null,
        #[OAT\Property(items: new OAT\Items(type: 'string'))]
        public array $tags = [],
        #[OAT\Property(items: new OAT\Items(type: CocktailIngredientRequest::class))]
        public array $ingredients = [],
        #[OAT\Property(items: new OAT\Items(type: 'integer'), description: 'List of existing image ids')]
        public array $images = [],
        #[OAT\Property(items: new OAT\Items(type: 'integer'), description: 'List of existing utensil ids')]
        public array $utensils = [],
        #[OAT\Property(example: 1, property: 'parent_cocktail_id')]
        public ?int $parentCocktailId = null,
        #[OAT\Property(example: 2023, property: 'year')]
        public ?int $year = null,
        #[OAT\Property(example: 'Jerry Thomas', property: 'author')]
        public ?string $author = null,
        #[OAT\Property(example: 'American Bar, London', property: 'origin_bar')]
        public ?string $originBar = null,
        #[OAT\Property(property: 'preparation_steps', type: 'array', minItems: 1, maxItems: 200, items: new OAT\Items(ref: PreparationStep::class), description: 'POST only. Store a complete plan atomically with its recipe. Every ingredient, amount, unit and optional flag must match the recipe. To edit an existing plan use PATCH /cocktails/{id}/knowledge.')]
        public ?array $preparationSteps = null,
        #[OAT\Property(property: 'practice_water_ml', type: ['number', 'null'], minimum: 0, maximum: 100000, description: 'POST only. Optional estimated water from the practice session in ml. Does not alter the recipe ABV or method.')]
        public ?float $practiceWaterMl = null,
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
            $request->input('preparation_steps'),
            $request->filled('practice_water_ml') ? $request->float('practice_water_ml') : null,
        );
    }
}
