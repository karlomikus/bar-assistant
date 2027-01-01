<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;

#[OA\Schema(required: ['name'])]
class IngredientRequest
{
    /**
     * @param int[] $images
     * @param ComplexIngredientPartRequest[] $complexIngredientParts
     * @param IngredientPriceRequest[] $prices
     */
    public function __construct(
        public int $barId,
        #[OA\Property(schema: new OA\Schema(example: 'Gin'))]
        public string $name,
        public int $userId,
        #[OA\Property(schema: new OA\Schema(example: 40.0))]
        public float $strength = 0.0,
        #[OA\Property(schema: new OA\Schema(example: 'Gin is a type of alcoholic spirit'))]
        public ?string $description = null,
        #[OA\Property(schema: new OA\Schema(example: 'Worldwide'))]
        public ?string $origin = null,
        #[OA\Property(schema: new OA\Schema(example: '#ffffff'))]
        public ?string $color = null,
        #[OA\Property(property: 'parent_ingredient_id', schema: new OA\Schema(example: 1))]
        public ?int $parentIngredientId = null,
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(type: 'integer'), description: 'Existing image ids'))]
        public array $images = [],
        #[OA\Property(property: 'complex_ingredient_parts', schema: new OA\Schema(items: new OA\Schema\Items(ref: ComplexIngredientPartRequest::class), description: 'Parts that make up this complex ingredient'))]
        public array $complexIngredientParts = [],
        #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(ref: IngredientPriceRequest::class)))]
        public array $prices = [],
        #[OA\Property(property: 'calculator_id', schema: new OA\Schema(example: 1, description: 'Calculator you want to attach to this ingredient'))]
        public ?int $calculatorId = null,
        #[OA\Property(property: 'sugar_g_per_ml', schema: new OA\Schema(example: 0.24))]
        public ?float $sugarContent = null,
        #[OA\Property(property: 'acidity', schema: new OA\Schema(example: 0.10))]
        public ?float $acidity = null,
        #[OA\Property(property: 'distillery', schema: new OA\Schema(example: 'Buffalo trace'))]
        public ?string $distillery = null,
        #[OA\Property(property: 'units', schema: new OA\Schema(example: 'ml', description: 'Default unit that would be used for this ingredient'))]
        public ?string $units = null,
        #[OA\Property(property: 'taste_descriptors', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'string'), example: ['Smoky', 'Sweet'], description: 'Taste descriptor names attached to the ingredient. Descriptors not in the static taste descriptor list are ignored.'))]
        public array $tasteDescriptors = [],
    ) {
    }

    public static function fromIlluminateRequest(Request $request, int $barId): self
    {
        $formPrices = $request->input('prices', []);

        $prices = [];
        if (is_array($formPrices)) {
            foreach ($formPrices as $price) {
                $prices[] = IngredientPriceRequest::fromArray($price);
            }
        }

        $formParts = $request->input('complex_ingredient_parts', []);

        $complexIngredientParts = [];
        foreach ($formParts as $part) {
            $complexIngredientParts[] = ComplexIngredientPartRequest::fromArray($part);
        }

        $formDescriptors = $request->input('taste_descriptors', []);
        $tasteDescriptors = is_array($formDescriptors) ? array_values(array_map(strval(...), $formDescriptors)) : [];

        return new self(
            $barId,
            $request->input('name'),
            $request->user()->id,
            $request->float('strength'),
            $request->input('description'),
            $request->input('origin'),
            $request->input('color'),
            $request->filled('parent_ingredient_id') ? $request->integer('parent_ingredient_id') : null,
            $request->input('images', []),
            $complexIngredientParts,
            $prices,
            $request->filled('calculator_id') ? $request->integer('calculator_id') : null,
            $request->filled('sugar_g_per_ml') ? $request->float('sugar_g_per_ml') : null,
            $request->filled('acidity') ? $request->float('acidity') : null,
            $request->input('distillery'),
            $request->input('units'),
            $tasteDescriptors,
        );
    }
}
