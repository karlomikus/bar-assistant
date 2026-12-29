<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OAT;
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
    #[OAT\Get(path: '/ingredients', tags: ['Ingredients'], operationId: 'listIngredients', description: 'Show a list of all ingredients in a bar', summary: 'List ingredients', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
        new BAO\Parameters\PageParameter(),
        new BAO\Parameters\PerPageParameter(),
        new OAT\Parameter(name: 'filter', in: 'query', description: 'Filter by attributes. You can specify multiple matching filter values by passing a comma separated list of values.', explode: true, style: 'deepObject', schema: new OAT\Schema(type: 'object', properties: [
            new OAT\Property(property: 'id', type: 'string', description: 'Filter by ingredient id(s)'),
            new OAT\Property(property: 'catalog_id', type: 'string', description: 'Stable official ingredient ID(s), comma separated'),
            new OAT\Property(property: 'name', type: 'string', description: 'Fuzzy Chinese or English name, alias or related term'),
            new OAT\Property(property: 'name_exact', type: 'string', description: 'Filter by ingredient name(s) (exact match)'),
            new OAT\Property(property: 'origin', type: 'string', description: 'Filter by ingredient origin name(s). Comma separated list of origin names. Exact match.'),
            new OAT\Property(property: 'distillery', type: 'string', description: 'Filter by ingredient distillery name(s). Comma separated list of distillery names. Exact match.'),
            new OAT\Property(property: 'taste_descriptor', type: 'string', description: 'Filter by attached taste descriptor name(s). Comma separated list of descriptor names. Case-insensitive match.'),
            new OAT\Property(property: 'taste_descriptor_match', type: 'string', enum: ['any', 'all'], description: 'How to combine multiple `taste_descriptor` values. `any` (default) matches ingredients with at least one of the given descriptors, `all` matches ingredients that have every given descriptor.'),
            new OAT\Property(property: 'created_user_id', type: 'string', description: 'Filter by user(s) who created the ingredient'),
            new OAT\Property(property: 'on_shopping_list', type: 'boolean', description: 'Show only ingredients that are on the shopping list'),
            new OAT\Property(property: 'on_shelf', type: 'boolean', description: 'Show only ingredients that are on the shelf'),
            new OAT\Property(property: 'bar_shelf', type: 'boolean', description: 'Show only ingredients that are on the bar shelf'),
            new OAT\Property(property: 'strength_min', type: 'number', format: 'float', description: 'Minimum ABV in percentage points, inclusive (e.g. 40 for 40% vol)'),
            new OAT\Property(property: 'strength_max', type: 'number', format: 'float', description: 'Maximum ABV in percentage points, inclusive (e.g. 40 for 40% vol)'),
            new OAT\Property(property: 'user_rating_min', type: 'float', description: 'Show only ingredients the requesting member has rated greater than or equal to given value'),
            new OAT\Property(property: 'average_rating_min', type: 'float', description: 'Show only ingredients with an average rating greater than or equal to given value'),
            new OAT\Property(property: 'review_recommendation', type: 'string', description: 'Show only ingredients with a review recommendation in the given comma separated list of `avoid`, `decent`, `recommend`'),
            new OAT\Property(property: 'main_ingredients', type: 'boolean', description: 'Show only ingredients that are used as main ingredients in cocktails'),
            new OAT\Property(property: 'complex', type: 'boolean', description: 'Show only ingredients that can be made with other ingredients'),
            new OAT\Property(property: 'parent_ingredient_id', type: 'string', description: 'Show only direct children of given ingredient. Use null as value to get ingredients without parent ingredient'),
            new OAT\Property(property: 'descendants_of', type: 'string', description: 'Show all descendants of given ingredient(s)'),
        ])),
        new OAT\Parameter(name: 'sort', in: 'query', description: 'Sort by attributes. Available attributes: `relevance` (exact and partial Chinese/English name matches for `filter[name]`), `name`, `created_at`, `strength`, `total_cocktails`.', schema: new OAT\Schema(type: 'string')),
        new OAT\Parameter(name: 'include', in: 'query', description: 'Comma-separated parentIngredient, prices, tasteDescriptors, substitutes (can_be_substituted_with and used_as_substitute_for), ingredientParts, descendants, ancestors, images.', schema: new OAT\Schema(type: 'string'), example: 'prices,tasteDescriptors,substitutes'),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(IngredientResource::class, [
            new OAT\Property(property: 'filters', type: 'object', required: ['origins', 'distilleries'], properties: [
                new OAT\Property(property: 'origins', type: 'array', items: new OAT\Items(type: 'object', required: ['name'], properties: [
                    new OAT\Property(property: 'name', type: 'string'),
                ])),
                new OAT\Property(property: 'distilleries', type: 'array', items: new OAT\Items(type: 'object', required: ['name'], properties: [
                    new OAT\Property(property: 'name', type: 'string'),
                ])),
                new OAT\Property(property: 'taste_descriptors', type: 'array', items: new OAT\Items(type: 'object', required: ['name'], properties: [
                    new OAT\Property(property: 'name', type: 'string'),
                    new OAT\Property(property: 'group', type: 'string', enum: ['taste', 'family', 'flavor', 'mouthfeel', 'body', 'finish', 'profile']),
                ])),
            ]),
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

    #[OAT\Get(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'showIngredient', description: 'Show a specific ingredient', summary: 'Show ingredient', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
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
            'substituteOptions.ingredient',
            'cocktailIngredientSubstitutes.cocktailIngredient.ingredient',
            'descendants',
            'ancestors',
            'ratings',
            'ingredientReviews',
            'tasteDescriptors'
        )
            ->withCount('cocktails')
            ->byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        return new IngredientResource($ingredient);
    }

    #[OAT\Post(path: '/ingredients', tags: ['Ingredients'], operationId: 'saveIngredient', description: 'Create a new ingredient', summary: 'Create ingredient', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [
            new OAT\JsonContent(ref: BAO\Schemas\IngredientRequest::class),
        ]
    ))]
    #[OAT\Response(response: 201, description: 'Successful response', headers: [
        new OAT\Header(header: 'Location', description: 'URL of the new resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\ValidationFailedResponse]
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

    #[OAT\Put(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'updateIngredient', description: 'Update a specific ingredient', summary: 'Update ingredient', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [
            new OAT\JsonContent(ref: BAO\Schemas\IngredientRequest::class),
        ]
    ))]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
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

    #[OAT\Delete(path: '/ingredients/{id}', tags: ['Ingredients'], operationId: 'deleteIngredient', description: 'Delete a specific ingredient', summary: 'Delete ingredient', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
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

    #[OAT\Get(path: '/ingredients/{id}/cocktails', tags: ['Ingredients'], operationId: 'ingredientCocktails', description: 'List all cocktails that use this ingredient', summary: 'List cocktails', parameters: [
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
            ->byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        $cocktailIds = DB::table('cocktail_ingredients')
            ->select('cocktail_id')
            ->where('ingredient_id', $ingredient->id) // Matches cocktails that use the ingredient directly
            ->union(
                DB::table('cocktail_ingredients')
                    ->select('cocktail_id')
                    ->join('cocktail_ingredient_substitutes', 'cocktail_ingredient_substitutes.cocktail_ingredient_id', '=', 'cocktail_ingredients.id')
                    ->where('cocktail_ingredient_substitutes.ingredient_id', $ingredient->id) // Matches cocktails that use the ingredient as a substitute
            )
            ->pluck('cocktail_id');

        $cocktails = Cocktail::where('bar_id', $ingredient->bar_id)
            ->whereIn('id', $cocktailIds)
            ->with('ingredients.ingredient')
            ->orderBy('name')
            ->paginate($request->input('per_page', 100));

        return CocktailBasicResource::collection($cocktails);
    }

    #[OAT\Get(path: '/ingredients/{id}/substitutes', tags: ['Ingredients'], operationId: 'ingredientSubstitutes', summary: 'List ingredient substitutes', description: 'Show a list of ingredients that are used as a substitute for this ingredient in cocktail recipes.', parameters: [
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
            ->byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        $ids = DB::table('cocktail_ingredients')
            ->select('cocktail_ingredient_substitutes.ingredient_id')
            ->where('cocktail_ingredients.ingredient_id', $ingredient->id)
            ->join('cocktail_ingredient_substitutes', 'cocktail_ingredient_substitutes.cocktail_ingredient_id', '=', 'cocktail_ingredients.id')
            ->pluck('cocktail_ingredient_substitutes.ingredient_id');

        $cocktails = Ingredient::where('bar_id', $ingredient->bar_id)
            ->whereIn('id', $ids)
            ->orderBy('name')
            ->paginate($request->input('per_page', 100));

        return IngredientBasicResource::collection($cocktails);
    }

    #[OAT\Get(path: '/ingredients/{idOrSlug}/similar', tags: ['Ingredients'], operationId: 'showSimilarIngredients', description: 'Shows a ranked list of ingredients similar to the given one. Similarity is scored from taste descriptors, ingredient family (parent), distillery, origin, strength and substitution links in cocktail recipes. Returns up to 5 ingredients by default.', summary: 'Show similar ingredients', parameters: [
        new OAT\Parameter(name: 'idOrSlug', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
        new OAT\Parameter(name: 'limit', in: 'query', description: 'Maximum number of similar ingredients to return', schema: new OAT\Schema(type: 'integer', default: 5, maximum: 50)),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(IngredientBasicResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function similar(\Kami\Cocktail\Services\IngredientService $ingredientRepo, Request $request, string $idOrSlug): JsonResource
    {
        $ingredient = Ingredient::byIdOrSlug($idOrSlug)->firstOrFail();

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

    #[OAT\Get(path: '/ingredients/{id}/tree', tags: ['Ingredients'], operationId: 'showIngredientTree', description: 'Show a ingredient hierarchy as a tree', summary: 'Show tree', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(IngredientTreeResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function tree(Request $request, string $idOrSlug): IngredientTreeResource
    {
        $ingredient = Ingredient::with('allChildren')
            ->byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $ingredient)) {
            abort(403);
        }

        return new IngredientTreeResource($ingredient);
    }
}
