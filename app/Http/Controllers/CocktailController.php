<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OAT;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\CocktailPrice;
use Kami\Cocktail\Models\PriceCategory;
use Kami\Cocktail\Models\CocktailMethod;
use Illuminate\Support\Facades\Validator;
use Kami\RecipeUtils\UnitConverter\Units;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Rules\ImageBelongsToBar;
use Kami\Cocktail\Knowledge\KnowledgeEdits;
use Kami\Cocktail\Rules\ResourceBelongsToBar;
use BarAssistant\Application\Image\ImageService;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Http\Requests\CocktailRequest;
use BarAssistant\Application\Bar\FavoriteService;
use Kami\Cocktail\Http\Resources\CocktailResource;
use BarAssistant\Application\Image\DTO\CreateImage;
use Kami\Cocktail\Http\Filters\CocktailQueryFilter;
use Kami\Cocktail\Services\Image\ImageUploadService;
use BarAssistant\Application\Bar\DTO\FavoriteRequest;
use Kami\Cocktail\Services\Image\ImageStorageService;
use BarAssistant\Application\Cocktail\CocktailService;
use Spatie\QueryBuilder\Exceptions\InvalidFilterQuery;
use BarAssistant\Application\Cocktail\DTO\CopyCocktail;
use Kami\Cocktail\Http\Resources\CocktailPriceResource;
use BarAssistant\Application\Cocktail\DTO\CreateCocktail;
use BarAssistant\Application\Cocktail\DTO\UpdateCocktail;
use Kami\Cocktail\External\Model\Schema as SchemaExternal;
use BarAssistant\Application\Cocktail\DTO\CocktailIngredient;
use Kami\Cocktail\OpenAPI\Schemas\CocktailRequest as CocktailDTO;
use BarAssistant\Application\Cocktail\DTO\ForceCocktailVisibility;
use BarAssistant\Application\Cocktail\DTO\ToggleCocktailVisibility;
use BarAssistant\Application\Cocktail\DTO\CocktailIngredientSubstitute;
use Kami\Cocktail\Services\CocktailService as InfrastructureCocktailService;

class CocktailController extends Controller
{
    #[OAT\Get(path: '/cocktails', tags: ['Cocktails'], operationId: 'listCocktails', description: 'Show a list of all cocktails in a bar', summary: 'List cocktails', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
        new BAO\Parameters\PageParameter(),
        new BAO\Parameters\PerPageParameter(),
        new OAT\Parameter(name: 'filter', in: 'query', description: 'Filter by attributes. You can specify multiple matching filter values by passing a comma separated list of values. The `author` and `origin_bar` filters use a pipe separated list of values.', explode: true, style: 'deepObject', schema: new OAT\Schema(type: 'object', properties: [
            new OAT\Property(property: 'id', type: 'string', description: 'Filter by cocktail ID(s)'),
            new OAT\Property(property: 'catalog_id', type: 'string', description: 'Stable official recipe ID(s), comma separated'),
            new OAT\Property(property: 'difficulty', type: 'string', description: 'One or more levels 1–3'),
            new OAT\Property(property: 'technique', type: 'string', description: 'Preparation technique IDs, for example shake or doubleStrain'),
            new OAT\Property(property: 'flavor', type: 'string', description: 'Chinese flavor terms'),
            new OAT\Property(property: 'tool', type: 'string', description: 'English utensil names, including those inferred from the recipe'),
            new OAT\Property(property: 'utensil_id', type: 'string', description: 'Utensil IDs in this bar, including inferred utensils'),
            new OAT\Property(property: 'base', type: 'string', description: 'Primary spirit or ancestor catalog IDs, for example gin or whiskey'),
            new OAT\Property(property: 'simulation', type: 'string', description: 'Simulation support level (guided, assisted, manual)'),
            new OAT\Property(property: 'name', type: 'string', description: 'Fuzzy Chinese or English name, alias or related term'),
            new OAT\Property(property: 'ingredient_name', type: 'string', description: 'Filter by cocktail ingredient names(s) (fuzzy search)'),
            new OAT\Property(property: 'tag_id', type: 'string', description: 'Filter by tag ID(s)'),
            new OAT\Property(property: 'created_user_id', type: 'string', description: 'Filter by creator ID(s)'),
            new OAT\Property(property: 'author', type: 'string', description: 'Filter by cocktail author name(s). Pipe separated list of author names. Exact match.'),
            new OAT\Property(property: 'origin_bar', type: 'string', description: 'Filter by origin bar name(s). Pipe separated list of origin bar names. Exact match.'),
            new OAT\Property(property: 'glass_id', type: 'string', description: 'Filter by glass ID(s)'),
            new OAT\Property(property: 'cocktail_method_id', type: 'string', description: 'Filter by cocktail method ID(s)'),
            new OAT\Property(property: 'collection_id', type: 'string', description: 'Filter by collection ID(s)'),
            new OAT\Property(property: 'favorites', type: 'boolean', description: 'Show only user favorites'),
            new OAT\Property(property: 'favorited_by_user', type: 'string', description: 'Show only cocktails favorited by any of the given users. Comma separated list of user IDs'),
            new OAT\Property(property: 'on_shelf', type: 'boolean', description: 'Show only cocktails on the user\'s shelf'),
            new OAT\Property(property: 'bar_shelf', type: 'boolean', description: 'Show only cocktails on the bar shelf'),
            new OAT\Property(property: 'user_shelves', type: 'string', description: 'Show only cocktails on the user\'s shelves. Comma separated list of user IDs'),
            new OAT\Property(property: 'shelf_ingredients', type: 'string', description: 'Show only cocktails that can be made with the given ingredients. Used as on-the-fly custom shelf filter'),
            new OAT\Property(property: 'is_public', type: 'boolean', description: 'Show only cocktails with public links'),
            new OAT\Property(property: 'user_rating_min', type: 'number', description: 'Filter by greater than or equal user rating'),
            new OAT\Property(property: 'user_rating_max', type: 'number', description: 'Filter by less than or equal user rating'),
            new OAT\Property(property: 'average_rating_min', type: 'number', description: 'Filter by greater than or equal average rating'),
            new OAT\Property(property: 'average_rating_max', type: 'number', description: 'Filter by less than or equal average rating'),
            new OAT\Property(property: 'abv_min', type: 'number', description: 'Minimum recipe ABV in percentage points, inclusive (e.g. 20 for 20% vol)'),
            new OAT\Property(property: 'abv_max', type: 'number', description: 'Maximum recipe ABV in percentage points, inclusive (e.g. 20 for 20% vol)'),
            new OAT\Property(property: 'year_min', type: 'number', description: 'Filter by greater than or equal recipe year'),
            new OAT\Property(property: 'year_max', type: 'number', description: 'Filter by less than or equal recipe year'),
            new OAT\Property(property: 'main_ingredient_id', type: 'string', description: 'Show only cocktails whose main ingredient is in the given list. Comma separated list of ingredient IDs'),
            new OAT\Property(property: 'ingredient_id', type: 'string', description: 'Show only cocktails that contain this ingredient. Comma separated list of ingredient IDs'),
            new OAT\Property(property: 'ingredient_substitute_id', type: 'string', description: 'Show only cocktails that contain this substitute. Comma separated list of ingredient IDs'),
            new OAT\Property(property: 'total_ingredients', type: 'number', description: 'Filter by total number of ingredients'),
            new OAT\Property(property: 'missing_ingredients', type: 'number', description: 'Filter by total number of missing ingredients'),
            new OAT\Property(property: 'missing_bar_ingredients', type: 'number', description: 'Filter by total number of missing bar ingredients'),
            new OAT\Property(property: 'specific_ingredients', type: 'string', description: 'Show cocktails that contain given ingredient ID(s)'),
            new OAT\Property(property: 'ignore_ingredients', type: 'string', description: 'Show cocktails that do not contain given ingredient ID(s)'),
            new OAT\Property(property: 'locked_bar_cocktails', type: 'boolean', description: 'Show only cocktails that bar can\'t make'),
        ])),
        new OAT\Parameter(name: 'sort', in: 'query', description: 'Sort by attributes. Available attributes: `relevance` (exact and partial Chinese/English name matches for `filter[name]`), `name`, `difficulty`, `created_at`, `average_rating`, `user_rating`, `abv`, `year`, `total_ingredients`, `reviews_count`, `missing_ingredients`, `missing_bar_ingredients`, `favorited_at`, `random`.', schema: new OAT\Schema(type: 'string')),
        new OAT\Parameter(name: 'include', in: 'query', description: 'Include additional relationships. Available relations: `glass`, `method`, `user`, `navigation`, `utensils`, `createdUser`, `updatedUser`, `images`, `tags`, `ingredients.ingredient`, `ratings`.', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(CocktailResource::class, [
            new OAT\Property(property: 'filters', type: 'object', required: ['authors', 'origin_bars'], properties: [
                new OAT\Property(property: 'authors', type: 'array', items: new OAT\Items(type: 'object', required: ['name'], properties: [
                    new OAT\Property(property: 'name', type: 'string'),
                ])),
                new OAT\Property(property: 'origin_bars', type: 'array', items: new OAT\Items(type: 'object', required: ['name'], properties: [
                    new OAT\Property(property: 'name', type: 'string'),
                ])),
            ]),
        ]),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function index(InfrastructureCocktailService $service, Request $request): JsonResource
    {
        try {
            $cocktails = new CocktailQueryFilter($service);
        } catch (InvalidFilterQuery $e) {
            abort(400, $e->getMessage());
        }

        $cocktails = $cocktails->paginate($request->input('per_page', 25));

        $authors = DB::table('cocktails')
            ->where('bar_id', bar()->id)
            ->whereNotNull('author')
            ->where('author', '!=', '')
            ->distinct()
            ->orderBy('author')
            ->pluck('author')
            ->map(fn ($name) => ['name' => $name]);

        $originBars = DB::table('cocktails')
            ->where('bar_id', bar()->id)
            ->whereNotNull('origin_bar')
            ->where('origin_bar', '!=', '')
            ->distinct()
            ->orderBy('origin_bar')
            ->pluck('origin_bar')
            ->map(fn ($name) => ['name' => $name]);

        return CocktailResource::collection($cocktails->withQueryString())->additional([
            'meta' => [
                'filters' => [
                    'authors' => $authors,
                    'origin_bars' => $originBars,
                ],
            ],
        ]);
    }

    #[OAT\Get(path: '/cocktails/{id}', tags: ['Cocktails'], operationId: 'showCocktail', description: 'Show details of a specific cocktail', summary: 'Show cocktail', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(CocktailResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(string $idOrSlug, Request $request): JsonResource
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->withRatings($request->user()->id)
            ->withDefaultRelations()
            ->firstOrFail();

        if ($request->user()->cannot('show', $cocktail)) {
            abort(403);
        }

        return new CocktailResource($cocktail);
    }

    #[OAT\Post(path: '/cocktails', tags: ['Cocktails'], operationId: 'saveCocktail', description: 'Create a new cocktail', summary: 'Create cocktail', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [
            new OAT\JsonContent(ref: BAO\Schemas\CocktailRequest::class),
        ]
    ))]
    #[OAT\Response(response: 201, description: 'Successful response', headers: [
        new OAT\Header(header: 'Location', description: 'URL of the new resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\ValidationFailedResponse]
    public function store(CocktailService $cocktailService, CocktailRequest $request): Response
    {
        if ($request->user()->cannot('create', Cocktail::class)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, bar()->id);

        $cocktailRequest = CocktailDTO::fromIlluminateRequest($request);
        $ingredientStrengths = Ingredient::whereIn('id', collect($cocktailRequest->ingredients)->pluck('id'))->pluck('strength', 'id');

        $ingredients = [];
        foreach ($cocktailRequest->ingredients as $requestIngredientDTO) {
            $substitutes = [];
            foreach ($requestIngredientDTO->substitutes as $requestSub) {
                $substitutes[] = new CocktailIngredientSubstitute(
                    ingredientId: $requestSub->ingredientId,
                    amount: $requestSub->amount,
                    units: $requestSub->units,
                    amountMax: $requestSub->amountMax,
                );
            }

            $ingredients[] = new CocktailIngredient(
                ingredientId: $requestIngredientDTO->id,
                strength: $ingredientStrengths[$requestIngredientDTO->id] ?? 0.0,
                amount: $requestIngredientDTO->amount,
                units: $requestIngredientDTO->units,
                sort: $requestIngredientDTO->sort,
                isOptional: $requestIngredientDTO->optional,
                isSpecified: $requestIngredientDTO->isSpecified,
                substitutes: $substitutes,
                amountMax: $requestIngredientDTO->amountMax,
                note: $requestIngredientDTO->note,
            );
        }

        $dilution = 0.0;
        if ($cocktailRequest->methodId) {
            $dilution = CocktailMethod::find($cocktailRequest->methodId)->dilution_percentage ?? 0.0;
        }

        $creation = new CreateCocktail(
            barId: $cocktailRequest->barId,
            name: $cocktailRequest->name,
            instructions: $cocktailRequest->instructions,
            userId: $cocktailRequest->userId,
            dilution: $dilution,
            description: $cocktailRequest->description,
            source: $cocktailRequest->source,
            garnish: $cocktailRequest->garnish,
            glassId: $cocktailRequest->glassId,
            methodId: $cocktailRequest->methodId,
            tags: $cocktailRequest->tags,
            ingredients: $ingredients,
            images: $cocktailRequest->images,
            utensils: $cocktailRequest->utensils,
            parentCocktailId: $cocktailRequest->parentCocktailId,
            year: $cocktailRequest->year,
            author: $cocktailRequest->author,
            originBar: $cocktailRequest->originBar,
        );

        $patch = $cocktailRequest->preparationSteps === null ? [] : KnowledgeEdits::validate([
            'steps' => $cocktailRequest->preparationSteps,
        ], cocktail: true);
        if ($cocktailRequest->practiceWaterMl !== null) {
            $patch['practice_water_ml'] = $cocktailRequest->practiceWaterMl;
        }
        $cocktailResult = DB::transaction(function () use ($cocktailService, $creation, $patch) {
            $result = $cocktailService->createCocktail($creation);
            if ($patch) {
                $model = Cocktail::query()->findOrFail($result->id);
                KnowledgeEdits::apply($model, $patch);
                resolve(KnowledgeSync::class)->cocktail($model);
            }
            return $result;
        });

        return new Response(status: 201, headers: ['Location' => route('cocktails.show', $cocktailResult->slug, false)]);
    }

    #[OAT\Put(path: '/cocktails/{id}', tags: ['Cocktails'], operationId: 'updateCocktail', description: 'Update a specific cocktail', summary: 'Update cocktail', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [
            new OAT\JsonContent(ref: BAO\Schemas\CocktailRequest::class),
        ]
    ))]
    #[BAO\SuccessfulResponse(response: 204)]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function update(CocktailService $cocktailService, CocktailRequest $request, int $id): Response
    {
        $cocktail = Cocktail::findOrFail($id);

        if ($request->user()->cannot('edit', $cocktail)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, $cocktail->bar_id);

        $cocktailRequest = CocktailDTO::fromIlluminateRequest($request, $cocktail->bar_id);
        $ingredientStrengths = Ingredient::whereIn('id', collect($cocktailRequest->ingredients)->pluck('id'))->pluck('strength', 'id');

        $ingredients = [];
        foreach ($cocktailRequest->ingredients as $requestIngredientDTO) {
            $substitutes = [];
            foreach ($requestIngredientDTO->substitutes as $requestSub) {
                $substitutes[] = new CocktailIngredientSubstitute(
                    ingredientId: $requestSub->ingredientId,
                    amount: $requestSub->amount,
                    units: $requestSub->units,
                    amountMax: $requestSub->amountMax,
                );
            }

            $ingredients[] = new CocktailIngredient(
                ingredientId: $requestIngredientDTO->id,
                strength: $ingredientStrengths[$requestIngredientDTO->id] ?? 0.0,
                amount: $requestIngredientDTO->amount,
                units: $requestIngredientDTO->units,
                sort: $requestIngredientDTO->sort,
                isOptional: $requestIngredientDTO->optional,
                isSpecified: $requestIngredientDTO->isSpecified,
                substitutes: $substitutes,
                amountMax: $requestIngredientDTO->amountMax,
                note: $requestIngredientDTO->note,
            );
        }

        $dilution = 0.0;
        if ($cocktailRequest->methodId) {
            $dilution = CocktailMethod::find($cocktailRequest->methodId)->dilution_percentage ?? 0.0;
        }

        $cocktailService->updateCocktail(new UpdateCocktail(
            cocktailId: $cocktail->id,
            barId: $cocktailRequest->barId,
            name: $cocktailRequest->name,
            instructions: $cocktailRequest->instructions,
            userId: $cocktailRequest->userId,
            dilution: $dilution,
            description: $cocktailRequest->description,
            source: $cocktailRequest->source,
            garnish: $cocktailRequest->garnish,
            glassId: $cocktailRequest->glassId,
            methodId: $cocktailRequest->methodId,
            tags: $cocktailRequest->tags,
            ingredients: $ingredients,
            images: $cocktailRequest->images,
            utensils: $cocktailRequest->utensils,
            parentCocktailId: $cocktailRequest->parentCocktailId,
            year: $cocktailRequest->year,
            author: $cocktailRequest->author,
            originBar: $cocktailRequest->originBar,
        ));

        return new Response(status: 204);
    }

    private function validateBarScopedResources(CocktailRequest $request, int $barId): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        Validator::make($request->all(), [
            'glass_id' => ['nullable', new ResourceBelongsToBar($barId, 'glasses')],
            'cocktail_method_id' => ['nullable', new ResourceBelongsToBar($barId, 'cocktail_methods')],
            'parent_cocktail_id' => ['nullable', new ResourceBelongsToBar($barId, 'cocktails')],
            'utensils.*' => [new ResourceBelongsToBar($barId, 'utensils')],
            'ingredients.*.ingredient_id' => [new ResourceBelongsToBar($barId, 'ingredients')],
            'ingredients.*.substitutes.*.ingredient_id' => [new ResourceBelongsToBar($barId, 'ingredients')],
            'images.*' => [new ImageBelongsToBar($barId, (int) $user->id)],
        ])->validate();
    }

    #[OAT\Delete(path: '/cocktails/{id}', tags: ['Cocktails'], operationId: 'deleteCocktail', description: 'Delete a specific cocktail', summary: 'Delete cocktail', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(Request $request, int $id): Response
    {
        $cocktail = Cocktail::findOrFail($id);

        if ($request->user()->cannot('delete', $cocktail)) {
            abort(403);
        }

        $cocktail->delete();

        return new Response(null, 204);
    }

    #[OAT\Post(path: '/cocktails/{id}/toggle-favorite', tags: ['Cocktails'], operationId: 'toggleCocktailFavorite', description: 'Marks cocktail as users favorite. Can be called again to remove the favorite.', summary: 'Toggle favorite', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new OAT\JsonContent(properties: [new OAT\Property(property: 'data', type: 'object', properties: [
            new OAT\Property(property: 'id', type: 'integer', example: 1),
            new OAT\Property(property: 'is_favorited', type: 'boolean', example: true),
        ])]),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function toggleFavorite(FavoriteService $favoriteService, Request $request, int $id): JsonResponse
    {
        $cocktail = Cocktail::findOrFail($id);
        if ($request->user()->cannot('show', $cocktail)) {
            abort(403);
        }

        $barMembership = $request->user()->getBarMembership($cocktail->bar_id);
        $userFavorite = $favoriteService->toggleFavorite(new FavoriteRequest($barMembership->id, $cocktail->id));

        return response()->json([
            'data' => ['id' => $id, 'is_favorited' => $userFavorite->isFavorited]
        ]);
    }

    #[OAT\Post(path: '/cocktails/{id}/public-link', tags: ['Cocktails'], operationId: 'createCocktailPublicLink', description: 'Create a public link that can be shared', summary: 'Create a public ID', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(CocktailResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function makePublic(CocktailService $cocktailService, Request $request, string $idOrSlug): Response
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('sharePublic', $cocktail)) {
            abort(403);
        }

        $cocktailService->toggleVisibility(new ToggleCocktailVisibility(
            $cocktail->id,
            ForceCocktailVisibility::Public,
        ));

        return new Response(status: 201, headers: ['Location' => route('public.cocktails.show', [$cocktail->bar_id, $cocktail->slug], false)]);
    }

    #[OAT\Delete(path: '/cocktails/{id}/public-link', tags: ['Cocktails'], operationId: 'deleteCocktailPublicLink', description: 'Delete a cocktail public link', summary: 'Delete public link', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function makePrivate(CocktailService $cocktailService, Request $request, string $idOrSlug): Response
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('edit', $cocktail)) {
            abort(403);
        }

        $cocktailService->toggleVisibility(new ToggleCocktailVisibility(
            $cocktail->id,
            ForceCocktailVisibility::Private,
        ));

        return new Response(null, 204);
    }

    #[OAT\Get(path: '/cocktails/{id}/share', tags: ['Cocktails'], operationId: 'shareCocktail', description: 'Get cocktail details in a specific shareable format', summary: 'Share cocktail', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
        new OAT\Parameter(name: 'type', in: 'query', description: 'Share format', schema: new OAT\Schema(type: 'string', enum: ['json', 'json-ld', 'yaml', 'yml', 'xml', 'text', 'markdown', 'md'])),
        new OAT\Parameter(name: 'units', in: 'query', description: 'Units of measurement', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new OAT\JsonContent(required: ['data'], properties: [
            new OAT\Property(property: 'data', type: 'object', required: ['type', 'content'], properties: [
                new OAT\Property(property: 'type', type: 'string', example: 'json'),
                new OAT\Property(property: 'content', type: 'string', example: '<content in requested format>'),
            ]),
        ]),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function share(Request $request, string $idOrSlug): JsonResponse
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->withDefaultRelations()
            ->firstOrFail();

        if ($request->user()->cannot('show', $cocktail)) {
            abort(403);
        }

        $type = $request->input('type', 'json');
        $units = Units::tryFrom($request->input('units', ''));

        $data = SchemaExternal::fromCocktailModel($cocktail, $units);

        $shareContent = null;

        if ($type === 'json') {
            $shareContent = json_encode($data->toSchema4Array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        if ($type === 'json-ld') {
            $shareContent = $data->cocktail->toJSONLD();
        }

        if ($type === 'yaml' || $type === 'yml') {
            $shareContent = $data->toYAML();
        }

        if ($type === 'xml') {
            $shareContent = $data->toXML();
        }

        if ($type === 'markdown' || $type === 'md') {
            $shareContent = $data->toMarkdown();
        }

        if ($shareContent === null) {
            abort(400, __('Requested type ":type" not supported', ['type' => $type]));
        }

        return response()->json([
            'data' => [
                'type' => $type,
                'content' => $shareContent,
            ]
        ]);
    }

    #[OAT\Get(path: '/cocktails/{id}/similar', tags: ['Cocktails'], operationId: 'showSimilarCocktails', description: 'Shows similar cocktails to the given cocktail. Prefers cocktails with same base ingredient.', summary: 'Show similar cocktails', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(CocktailResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function similar(InfrastructureCocktailService $cocktailRepo, Request $request, string $idOrSlug): JsonResource
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)->with('ingredients.ingredient')->firstOrFail();

        if ($request->user()->cannot('show', $cocktail)) {
            abort(403);
        }

        $relatedCocktailIds = $cocktailRepo->getSimilarCocktails($cocktail, $request->input('limit', 5));
        $relatedCocktails = Cocktail::whereIn('id', $relatedCocktailIds)
            ->with(
                'images',
                'ratings',
                'ingredients.ingredient.bar',
                'bar.shelfIngredients',
            )
            ->get();

        return CocktailResource::collection($relatedCocktails);
    }

    #[OAT\Post(path: '/cocktails/{id}/copy', tags: ['Cocktails'], operationId: 'copyCocktail', description: 'Create a copy of a cocktail', summary: 'Copy cocktail', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[OAT\Response(response: 201, description: 'Successful response', headers: [
        new OAT\Header(header: 'Location', description: 'URL of the new resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function copy(string $idOrSlug, CocktailService $cocktailService, ImageUploadService $imageUploadService, ImageService $imageService, ImageStorageService $imageStorage, Request $request): Response
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->firstOrFail();

        if ($request->user()->cannot('show', $cocktail) || $request->user()->cannot('create', Cocktail::class) || $cocktail->bar_id !== bar()->id) {
            abort(403);
        }

        $images = [];
        foreach ($cocktail->images as $image) {
            $stream = $imageStorage->readStream($image);
            try {
                $imageContents = stream_get_contents($stream);
            } finally {
                fclose($stream);
            }

            if ($imageContents !== false) {
                $uploadedImage = $imageUploadService->uploadImage($imageContents);
                $imageResult = $imageService->createImage(new CreateImage(
                    imageFilePath: $uploadedImage->path,
                    imageFileExtension: $uploadedImage->extension,
                    userId: $request->user()->id,
                    sort: $image->sort,
                    copyright: $image->copyright,
                    placeholderHash: $uploadedImage->placeholderHash,
                ));

                $images[] = $imageResult->id;
            }
        }

        $newCocktailResult = $cocktailService->copyCocktail(new CopyCocktail(
            barId: bar()->id,
            cocktailId: $cocktail->id,
            userId: $request->user()->id,
            images: $images,
        ));

        return new Response(status: 201, headers: ['Location' => route('cocktails.show', $newCocktailResult->id, false)]);
    }

    #[OAT\Get(path: '/cocktails/{id}/prices', tags: ['Cocktails'], operationId: 'getCocktailPrices', summary: 'Show cocktail prices', description: 'Show calculated prices categorized by bar price categories. Prices are calculated using ingredient prices. If price category is missing, the ingredients don\'t have a price in that category. If there are multiple prices in category, the minimum price is used. Keep in mind that the price is just an estimate and might not be accurate.', parameters: [
        new OAT\Parameter(name: 'id', in: 'path', required: true, description: 'Database id or slug of a resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(CocktailPriceResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function prices(Request $request, string $idOrSlug): JsonResource
    {
        $cocktail = Cocktail::byIdOrSlug($idOrSlug)
            ->firstOrFail()
            ->load(['ingredients.ingredient.prices.priceCategory']);

        if ($request->user()->cannot('show', $cocktail)) {
            abort(403);
        }

        $results = [];
        $categories = PriceCategory::where('bar_id', $cocktail->bar_id)->get();

        foreach ($categories as $category) {
            $result = new CocktailPriceResource(new CocktailPrice($category, $cocktail));

            $results[] = $result;
        }

        return CocktailPriceResource::collection($results);
    }
}
