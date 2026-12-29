<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kami\Cocktail\OpenAPI as BAO;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Validator;
use Kami\Cocktail\Rules\ImageBelongsToBar;
use Kami\Cocktail\Rules\ResourceBelongsToBar;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Http\Requests\IngredientRequest;
use Kami\Cocktail\Http\Resources\IngredientResource;
use Kami\Cocktail\Http\Filters\IngredientQueryFilter;
use Spatie\QueryBuilder\Exceptions\InvalidFilterQuery;
use Kami\Cocktail\Http\Resources\CocktailBasicResource;
use Kami\Cocktail\Http\Resources\IngredientTreeResource;
use Kami\Cocktail\Http\Resources\IngredientBasicResource;
use BarAssistant\Application\Ingredient\IngredientService;
use BarAssistant\Application\Ingredient\DTO\CreateIngredient;
use BarAssistant\Application\Ingredient\DTO\CreateIngredientPrice;
use BarAssistant\Application\Ingredient\DTO\UpdateIngredientRequest;
use Kami\Cocktail\OpenAPI\Schemas\IngredientRequest as IngredientDTO;

class IngredientController extends Controller
{
    #[OA\Operation\Get(path: '/ingredients', tags: ['Ingredients'], operationId: 'listIngredients', description: 'Show a list of all ingredients in a bar', summary: 'List ingredients', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
        new BAO\Parameters\PageParameter(),
        new BAO\Parameters\PerPageParameter(),
        new OA\Parameter(name: 'filter', in: 'query', description: 'Filter by attributes. You can specify multiple matching filter values by passing a comma separated list of values.', explode: true, style: 'deepObject', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'id', schema: new OA\Schema(type: 'string', description: 'Filter by ingredient id(s)')),
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', description: 'Filter by ingredient name(s) (fuzzy search)')),
            new OA\Property(property: 'name_exact', schema: new OA\Schema(type: 'string', description: 'Filter by ingredient name(s) (exact match)')),
            new OA\Property(property: 'origin', schema: new OA\Schema(type: 'string', description: 'Filter by ingredient origin name(s). Comma separated list of origin names. Exact match.')),
            new OA\Property(property: 'distillery', schema: new OA\Schema(type: 'string', description: 'Filter by ingredient distillery name(s). Comma separated list of distillery names. Exact match.')),
            new OA\Property(property: 'taste_descriptor', schema: new OA\Schema(type: 'string', description: 'Filter by attached taste descriptor name(s). Comma separated list of descriptor names. Case-insensitive match.')),
            new OA\Property(property: 'taste_descriptor_match', schema: new OA\Schema(type: 'string', enum: ['any', 'all'], description: 'How to combine multiple `taste_descriptor` values. `any` (default) matches ingredients with at least one of the given descriptors, `all` matches ingredients that have every given descriptor.')),
            new OA\Property(property: 'created_user_id', schema: new OA\Schema(type: 'string', description: 'Filter by user(s) who created the ingredient')),
            new OA\Property(property: 'on_shopping_list', schema: new OA\Schema(type: 'boolean', description: 'Show only ingredients that are on the shopping list')),
            new OA\Property(property: 'on_shelf', schema: new OA\Schema(type: 'boolean', description: 'Show only ingredients that are on the shelf')),
            new OA\Property(property: 'bar_shelf', schema: new OA\Schema(type: 'boolean', description: 'Show only ingredients that are on the bar shelf')),
            new OA\Property(property: 'strength_min', schema: new OA\Schema(type: 'number', description: 'Show only ingredients with strength greater than or equal to given value', format: 'float')),
            new OA\Property(property: 'strength_max', schema: new OA\Schema(type: 'number', description: 'Show only ingredients with strength less than or equal to given value', format: 'float')),
            new OA\Property(property: 'user_rating_min', schema: new OA\Schema(type: 'number', description: 'Show only ingredients the requesting member has rated greater than or equal to given value', format: 'float')),
            new OA\Property(property: 'average_rating_min', schema: new OA\Schema(type: 'number', description: 'Show only ingredients with an average rating greater than or equal to given value', format: 'float')),
            new OA\Property(property: 'review_recommendation', schema: new OA\Schema(type: 'string', description: 'Show only ingredients with a review recommendation in the given comma separated list of `avoid`, `decent`, `recommend`')),
            new OA\Property(property: 'main_ingredients', schema: new OA\Schema(type: 'boolean', description: 'Show only ingredients that are used as main ingredients in cocktails')),
            new OA\Property(property: 'complex', schema: new OA\Schema(type: 'boolean', description: 'Show only ingredients that can be made with other ingredients')),
            new OA\Property(property: 'parent_ingredient_id', schema: new OA\Schema(type: 'string', description: 'Show only direct children of given ingredient. Use null as value to get ingredients without parent ingredient')),
            new OA\Property(property: 'descendants_of', schema: new OA\Schema(type: 'string', description: 'Show all descendants of given ingredient(s)')),
        ])),
        new OA\Parameter(name: 'sort', in: 'query', description: 'Sort by attributes. Available attributes: `name`, `created_at`, `strength`, `total_cocktails`.', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'include', in: 'query', description: 'Include additional relationships. Available relations: `parentIngredient`, `varieties`, `prices`, `ingredientParts`, `descendants`, `ancestors`, `images`.', schema: new OA\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(IngredientResource::class, [
            new OA\Property(property: 'filters', schema: new OA\Schema(type: 'object', required: ['origins', 'distilleries'], properties: [
                new OA\Property(property: 'origins', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['name'], properties: [
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
                new OA\Property(property: 'distilleries', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['name'], properties: [
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
                new OA\Property(property: 'taste_descriptors', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', required: ['name'], properties: [
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'group', schema: new OA\Schema(type: 'string', enum: ['taste', 'family', 'flavor', 'mouthfeel', 'body', 'finish', 'profile'])),
                ]))),
            ])),
        ]),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function index(\Kami\Cocktail\Services\IngredientService $ingredientQuery, Request $request): JsonResource
    {
        try {
            $ingredients = new IngredientQueryFilter($ingredientQuery)->paginate($request->input('per_page', 50));
        } catch (InvalidFilterQuery $e) {
            abort(400, $e->getMessage());
        }

        $origins = DB::table('ingredients')
            ->where('bar_id', bar()->id)
            ->whereNotNull('origin')
            ->where('origin', '!=', '')
            ->distinct()
            ->orderByRaw('LOWER(origin) ASC')
            ->pluck('origin')
            ->map(fn ($name) => ['name' => $name]);

        $distilleries = DB::table('ingredients')
            ->where('bar_id', bar()->id)
            ->whereNotNull('distillery')
            ->where('distillery', '!=', '')
            ->distinct()
            ->orderByRaw('LOWER(distillery) ASC')
            ->pluck('distillery')
            ->map(fn ($name) => ['name' => $name]);

        $tasteDescriptors = DB::table('ingredient_taste_descriptor')
            ->join('ingredients', 'ingredients.id', '=', 'ingredient_taste_descriptor.ingredient_id')
            ->join('taste_descriptors', 'taste_descriptors.id', '=', 'ingredient_taste_descriptor.taste_descriptor_id')
            ->where('ingredients.bar_id', bar()->id)
            ->groupBy('taste_descriptors.name', 'taste_descriptors.group')
            ->orderByRaw('LOWER(taste_descriptors.name) ASC')
            ->get(['taste_descriptors.name', 'taste_descriptors.group'])
            ->map(fn (object $descriptor) => ['name' => $descriptor->name, 'group' => $descriptor->group]);

        return IngredientResource::collection($ingredients->withQueryString())->additional([
            'meta' => [
                'filters' => [
                    'origins' => $origins,
                    'distilleries' => $distilleries,
                    'taste_descriptors' => $tasteDescriptors,
                ],
            ],
        ]);
    }

    #[OA\Operation\Get(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'showIngredient', description: 'Show a specific ingredient', summary: 'Show ingredient', parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OA\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(IngredientResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(Request $request, string $idOrSlug): JsonResource
    {
        $ingredient = Ingredient::with(
            'cocktails',
            'images',
            'parentIngredient',
            'createdUser',
            'updatedUser',
            'ingredientParts.ingredient',
            'prices.priceCategory',
            'cocktailIngredientSubstitutes.cocktailIngredient.ingredient',
            'descendants',
            'ancestors',
            'ratings',
            'ingredientReviews',
            'tasteDescriptors'
        )
            ->withCount('cocktails')
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        return new IngredientResource($ingredient);
    }

    #[OA\Operation\Post(path: '/ingredients', tags: ['Ingredients'], operationId: 'saveIngredient', description: 'Create a new ingredient', summary: 'Create ingredient', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\IngredientRequest::class),
        ]
    ))]
    #[OA\Response(response: 201, description: 'Successful response', headers: [
        new OA\Header(header: 'Location', description: 'URL of the new resource', schema: new OA\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function store(IngredientService $ingredientService, IngredientRequest $request): Response
    {
        if ($request->user()->cannot('create', Ingredient::class)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, bar()->id);

        $dto = IngredientDTO::fromIlluminateRequest($request, bar()->id);

        $prices = [];
        foreach ($dto->prices as $price) {
            $prices[] = new CreateIngredientPrice(
                priceCategoryId: $price->priceCategoryId,
                price: $price->price,
                amount: $price->amount,
                units: $price->units,
                description: $price->description,
            );
        }

        $parts = [];
        foreach ($dto->complexIngredientParts as $part) {
            $parts[] = new \BarAssistant\Application\Ingredient\DTO\ComplexIngredientPart(
                ingredientId: $part->ingredientId,
                amount: $part->amount,
                amountMax: $part->amountMax,
                units: $part->units,
                note: $part->note,
            );
        }

        $ingredientResult = $ingredientService->createIngredient(
            new CreateIngredient(
                bar()->id,
                $dto->name,
                $request->user()->id,
                $dto->strength,
                $dto->description,
                $dto->origin,
                $dto->color,
                $dto->parentIngredientId,
                $dto->images,
                $parts,
                $prices,
                $dto->calculatorId,
                $dto->sugarContent,
                $dto->acidity,
                $dto->distillery,
                $dto->units,
                $dto->tasteDescriptors,
            )
        );

        return new Response()
            ->setStatusCode(201)
            ->header('Location', route('ingredients.show', $ingredientResult->id, false));
    }

    #[OA\Operation\Put(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'updateIngredient', description: 'Update a specific ingredient', summary: 'Update ingredient', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\IngredientRequest::class),
        ]
    ))]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function update(IngredientService $ingredientService, IngredientRequest $request, int $id): Response
    {
        $ingredient = Ingredient::findOrFail($id);

        if ($request->user()->cannot('edit', $ingredient)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, $ingredient->bar_id);

        $dto = IngredientDTO::fromIlluminateRequest($request, $ingredient->bar_id);

        $prices = [];
        foreach ($dto->prices as $price) {
            $prices[] = new CreateIngredientPrice(
                priceCategoryId: $price->priceCategoryId,
                price: $price->price,
                amount: $price->amount,
                units: $price->units,
                description: $price->description,
            );
        }

        $parts = [];
        foreach ($dto->complexIngredientParts as $part) {
            $parts[] = new \BarAssistant\Application\Ingredient\DTO\ComplexIngredientPart(
                ingredientId: $part->ingredientId,
                amount: $part->amount,
                amountMax: $part->amountMax,
                units: $part->units,
                note: $part->note,
            );
        }

        $ingredientService->updateIngredient(
            new UpdateIngredientRequest(
                $id,
                $dto->name,
                $request->user()->id,
                $dto->strength,
                $dto->description,
                $dto->origin,
                $dto->color,
                $dto->parentIngredientId,
                $dto->images,
                $parts,
                $prices,
                $dto->calculatorId,
                $dto->sugarContent,
                $dto->acidity,
                $dto->distillery,
                $dto->units,
                $dto->tasteDescriptors,
            )
        );

        return new Response(status: 204);
    }

    private function validateBarScopedResources(IngredientRequest $request, int $barId): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        Validator::make($request->all(), [
            'calculator_id' => ['nullable', new ResourceBelongsToBar($barId, 'calculators')],
            'parent_ingredient_id' => ['nullable', new ResourceBelongsToBar($barId, 'ingredients')],
            'complex_ingredient_parts.*.ingredient_id' => [new ResourceBelongsToBar($barId, 'ingredients')],
            'prices.*.price_category_id' => [new ResourceBelongsToBar($barId, 'price_categories')],
            'images.*' => [new ImageBelongsToBar($barId, (int) $user->id)],
        ])->validate();
    }

    #[OA\Operation\Delete(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'deleteIngredient', description: 'Delete a specific ingredient', summary: 'Delete ingredient', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(IngredientService $ingredientService, Request $request, int $id): Response
    {
        $ingredient = Ingredient::findOrFail($id);

        if ($request->user()->cannot('delete', $ingredient)) {
            abort(403);
        }

        $ingredientService->deleteIngredient($id);

        return new Response(null, 204);
    }

    #[OA\Operation\Get(path: '/ingredients/{id}/cocktails', tags: ['Ingredients'], operationId: 'ingredientCocktails', description: 'List all cocktails that use this ingredient', summary: 'List cocktails', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new BAO\Parameters\PageParameter(),
        new BAO\Parameters\PerPageParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(CocktailBasicResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function cocktails(Request $request, string $idOrSlug): JsonResource
    {
        $ingredient = Ingredient::with('cocktails')
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        $cocktailIds = DB::table('cocktail_ingredients')
            ->select('cocktail_id')
            ->where('ingredient_id', $idOrSlug) // Matches cocktails that use the ingredient directly
            ->union(
                DB::table('cocktail_ingredients')
                    ->select('cocktail_id')
                    ->join('cocktail_ingredient_substitutes', 'cocktail_ingredient_substitutes.cocktail_ingredient_id', '=', 'cocktail_ingredients.id')
                    ->where('cocktail_ingredient_substitutes.ingredient_id', $idOrSlug) // Matches cocktails that use the ingredient as a substitute
            )
            ->pluck('cocktail_id');

        $cocktails = Cocktail::where('bar_id', $ingredient->bar_id)
            ->whereIn('id', $cocktailIds)
            ->with('ingredients.ingredient')
            ->orderBy('name')
            ->paginate($request->input('per_page', 100));

        return CocktailBasicResource::collection($cocktails);
    }

    #[OA\Operation\Get(path: '/ingredients/{id}/substitutes', tags: ['Ingredients'], operationId: 'ingredientSubstitutes', summary: 'List ingredient substitutes', description: 'Show a list of ingredients that are used as a substitute for this ingredient in cocktail recipes.', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new BAO\Parameters\PageParameter(),
        new BAO\Parameters\PerPageParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(IngredientBasicResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function substitutes(Request $request, string $idOrSlug): JsonResource
    {
        $ingredient = Ingredient::with('cocktails')
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        $ids = DB::table('cocktail_ingredients')
            ->select('cocktail_ingredient_substitutes.ingredient_id')
            ->where('cocktail_ingredients.ingredient_id', $idOrSlug)
            ->join('cocktail_ingredient_substitutes', 'cocktail_ingredient_substitutes.cocktail_ingredient_id', '=', 'cocktail_ingredients.id')
            ->pluck('cocktail_ingredient_substitutes.ingredient_id');

        $cocktails = Ingredient::where('bar_id', $ingredient->bar_id)
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->paginate($request->input('per_page', 100));

        return IngredientBasicResource::collection($cocktails);
    }

    #[OA\Operation\Get(path: '/ingredients/{idOrSlug}/similar', tags: ['Ingredients'], operationId: 'showSimilarIngredients', description: 'Shows a ranked list of ingredients similar to the given one. Similarity is scored from taste descriptors, ingredient family (parent), distillery, origin, strength and substitution links in cocktail recipes. Returns up to 5 ingredients by default.', summary: 'Show similar ingredients', parameters: [
        new OA\Parameter(name: 'idOrSlug', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'limit', in: 'query', description: 'Maximum number of similar ingredients to return', schema: new OA\Schema(type: 'integer', default: 5, maximum: 50)),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(IngredientBasicResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function similar(\Kami\Cocktail\Services\IngredientService $ingredientRepo, Request $request, string $idOrSlug): JsonResource
    {
        $ingredient = Ingredient::where('id', $idOrSlug)->orWhere('slug', $idOrSlug)->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        $limit = min(max((int) $request->input('limit', 5), 0), 50);

        $similarIngredientIds = $ingredientRepo->getSimilarIngredients($ingredient, $limit);
        // Keep the similarity ranking; hydration must not reorder the results
        $similarIngredients = Ingredient::whereIn('id', $similarIngredientIds)
            ->with('images', 'ancestors')
            ->get()
            ->keyBy('id');

        $orderedIngredients = collect($similarIngredientIds)
            ->map(fn (int $ingredientId) => $similarIngredients->get($ingredientId))
            ->filter();

        return IngredientBasicResource::collection($orderedIngredients);
    }

    #[OA\Operation\Get(path: '/ingredients/{id}/tree', tags: ['Ingredients'], operationId: 'showIngredientTree', description: 'Show a ingredient hierarchy as a tree', summary: 'Show tree', parameters: [
        new OA\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OA\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(IngredientTreeResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function tree(Request $request, string $idOrSlug): IngredientTreeResource
    {
        $ingredient = Ingredient::with('allChildren')
            ->where('id', $idOrSlug)
            ->orWhere('slug', $idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        return new IngredientTreeResource($ingredient);
    }
}
