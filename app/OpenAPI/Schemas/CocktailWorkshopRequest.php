<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(required: ['name'])]
readonly class CocktailWorkshopRequest
{
    /**
     * @param CocktailWorkshopIngredientRequest[] $ingredients
     */
    public function __construct(
        #[OAT\Property(example: 'My Negroni Riff')]
        public string $name,
        #[OAT\Property(example: 'Batch 3 tasting notes...')]
        public ?string $notes = null,
        #[OAT\Property(property: 'cocktail_method_id', example: 1)]
        public ?int $methodId = null,
        #[OAT\Property(property: 'glass_id', example: 1)]
        public ?int $glassId = null,
        #[OAT\Property(property: 'parent_cocktail_id', example: 1)]
        public ?int $parentCocktailId = null,
        #[OAT\Property(property: 'template_key', example: 'negroni')]
        public ?string $templateKey = null,
        #[OAT\Property(items: new OAT\Items(type: CocktailWorkshopIngredientRequest::class))]
        public array $ingredients = [],
    ) {
    }

    public static function fromIlluminateRequest(\Illuminate\Http\Request $request): self
    {
        /** @var array<mixed> */
        $formIngredients = $request->post('ingredients', []);

        $ingredients = [];
        foreach ($formIngredients as $formIngredient) {
            $ingredients[] = CocktailWorkshopIngredientRequest::fromArray($formIngredient);
        }

        return new self(
            $request->input('name'),
            $request->input('notes'),
            $request->filled('cocktail_method_id') ? $request->integer('cocktail_method_id') : null,
            $request->filled('glass_id') ? $request->integer('glass_id') : null,
            $request->filled('parent_cocktail_id') ? $request->integer('parent_cocktail_id') : null,
            $request->input('template_key'),
            $ingredients,
        );
    }
}
