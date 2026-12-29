<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers\Public;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\Tag;
use Kami\Cocktail\Models\Glass;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Support\Facades\Cache;
use Kami\Cocktail\Models\CocktailMethod;
use Kami\Cocktail\Http\Controllers\Controller;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\QueryBuilder\Exceptions\InvalidFilterQuery;
use Kami\Cocktail\Http\Filters\PublicCocktailQueryFilter;
use Kami\Cocktail\Http\Resources\Public\CocktailResource;

class CocktailController extends Controller
{
    #[OA\Operation\Get(path: '/public/bars/{slugOrId}/cocktails', tags: ['Public'], operationId: 'listPublicBarCocktails', description: 'List and filter bar cocktails. To access this endpoint the bar must be marked as public.', summary: 'List cocktails', parameters: [
        new OA\Parameter(name: 'slugOrId', in: 'path', required: true, description: 'Database id or slug of bar', schema: new OA\Schema(type: 'string')),
        new BAO\Parameters\PageParameter(),
        new OA\Parameter(name: 'filter', in: 'query', description: 'Filter by attributes. You can specify multiple matching filter values by passing a comma separated list of values.', explode: true, style: 'deepObject', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', description: 'Filter by cocktail names(s) (fuzzy search)')),
            new OA\Property(property: 'ingredient_name', schema: new OA\Schema(type: 'string', description: 'Filter by cocktail ingredient names(s) (fuzzy search)')),
            new OA\Property(property: 'tag', schema: new OA\Schema(type: 'string', description: 'Filter by cocktail tag name(s) (fuzzy search)')),
            new OA\Property(property: 'glass', schema: new OA\Schema(type: 'string', description: 'Filter by cocktail glass type name(s) (fuzzy search)')),
            new OA\Property(property: 'method', schema: new OA\Schema(type: 'string', description: 'Filter by cocktail method name(s) (fuzzy search)')),
            new OA\Property(property: 'bar_shelf', schema: new OA\Schema(type: 'boolean', description: 'Show only cocktails on the bar shelf')),
            new OA\Property(property: 'collection_id', schema: new OA\Schema(type: 'string', description: 'Filter by shared collection ID(s), comma-separated')),
            new OA\Property(property: 'abv', schema: new OA\Schema(type: 'number', description: 'Filter by greater than or equal ABV. Use >=, >, <=, < operators (e.g., `filter[abv]=>=20` to get cocktails with ABV greater than or equal to 20).')),
            new OA\Property(property: 'abv_min', schema: new OA\Schema(type: 'number', description: 'Filter by minimum ABV, inclusive')),
            new OA\Property(property: 'abv_max', schema: new OA\Schema(type: 'number', description: 'Filter by maximum ABV, inclusive')),
            new OA\Property(property: 'average_rating_min', schema: new OA\Schema(type: 'number', description: 'Filter by minimum average member rating, inclusive')),
            new OA\Property(property: 'tag_id', schema: new OA\Schema(type: 'string', description: 'Filter by exact tag ID(s), comma-separated')),
            new OA\Property(property: 'glass_id', schema: new OA\Schema(type: 'string', description: 'Filter by exact glass type ID(s), comma-separated')),
            new OA\Property(property: 'cocktail_method_id', schema: new OA\Schema(type: 'string', description: 'Filter by exact cocktail method ID(s), comma-separated')),
            new OA\Property(property: 'total_ingredients', schema: new OA\Schema(type: 'integer', description: 'Filter by minimum total ingredient count, inclusive')),
        ])),
        new OA\Parameter(name: 'sort', in: 'query', description: 'Sort by attributes. Available attributes: `name`, `created_at`, `abv`, `random`.', schema: new OA\Schema(type: 'string')),
    ], security: [])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\PaginateData(CocktailResource::class, [
            new OA\Property(property: 'filters', schema: new OA\Schema(type: 'object', required: ['collections', 'tags', 'glasses', 'methods'], properties: [
                new OA\Property(property: 'collections', schema: new OA\Schema(type: 'array', required: ['id', 'name'], items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
                new OA\Property(property: 'tags', schema: new OA\Schema(type: 'array', required: ['id', 'name'], items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
                new OA\Property(property: 'glasses', schema: new OA\Schema(type: 'array', required: ['id', 'name'], items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
                new OA\Property(property: 'methods', schema: new OA\Schema(type: 'array', required: ['id', 'name'], items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'id', schema: new OA\Schema(type: 'integer')),
                    new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
                ]))),
            ]))
        ]),
    ])]
    #[BAO\NotFoundResponse]
    public function index(Request $request, string $slugOrId): JsonResource
    {
        $bar = Bar::where('slug', $slugOrId)->orWhere('id', $slugOrId)->firstOrFail();
        if (!$bar->isPublic()) {
            abort(404);
        }

        $cocktailCollections = \Kami\Cocktail\Models\Collection::where('is_bar_shared', true)
            ->join('bar_memberships', 'bar_memberships.id', '=', 'collections.bar_membership_id')
            ->where('bar_memberships.bar_id', $bar->id)
            ->has('cocktails')
            ->orderBy('name')
            ->get(['collections.id', 'collections.name']);

        $cocktailTags = Tag::query()
            ->select('tags.id', 'tags.name')
            ->join('cocktail_tag', 'cocktail_tag.tag_id', '=', 'tags.id')
            ->join('cocktails', 'cocktails.id', '=', 'cocktail_tag.cocktail_id')
            ->where('cocktails.bar_id', $bar->id)
            ->distinct()
            ->orderBy('tags.name')
            ->get();

        $cocktailGlasses = Glass::query()
            ->select('glasses.id', 'glasses.name')
            ->join('cocktails', 'cocktails.glass_id', '=', 'glasses.id')
            ->where('cocktails.bar_id', $bar->id)
            ->distinct()
            ->orderBy('glasses.name')
            ->get();

        $cocktailMethods = CocktailMethod::query()
            ->select('cocktail_methods.id', 'cocktail_methods.name')
            ->join('cocktails', 'cocktails.cocktail_method_id', '=', 'cocktail_methods.id')
            ->where('cocktails.bar_id', $bar->id)
            ->distinct()
            ->orderBy('cocktail_methods.name')
            ->get();

        $additionalData = ['meta' => ['filters' => ['collections' => $cocktailCollections, 'tags' => $cocktailTags, 'glasses' => $cocktailGlasses, 'methods' => $cocktailMethods]]];

        $queryParams = $request->only(['filter', 'sort', 'page']);
        ksort($queryParams);
        $cacheKey = 'public_cocktails_index:' . $bar->id . ':' . sha1(http_build_query($queryParams));

        if (Cache::has($cacheKey)) {
            $cocktails = Cache::get($cacheKey);

            return CocktailResource::collection($cocktails->withQueryString())->additional($additionalData);
        }

        try {
            $cocktailsQuery = new PublicCocktailQueryFilter($bar);
        } catch (InvalidFilterQuery $e) {
            abort(400, $e->getMessage());
        }

        $cocktails = $cocktailsQuery->paginate(52);

        Cache::put($cacheKey, $cocktails, 3600);

        return CocktailResource::collection($cocktails->withQueryString())->additional($additionalData);
    }

    #[OA\Operation\Get(path: '/public/bars/{slugOrId}/cocktails/{cocktailSlug}', tags: ['Public'], operationId: 'showPublicBarCocktail', description: 'Show public information about cocktail.', summary: 'Show cocktail', parameters: [
        new OA\Parameter(name: 'slugOrId', in: 'path', required: true, description: 'Database id of bar', schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'cocktailSlug', in: 'path', required: true, description: 'Cocktail slug or public ID', schema: new OA\Schema(type: 'string')),
    ], security: [])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(CocktailResource::class),
    ])]
    #[BAO\NotFoundResponse]
    public function show(string $barId, string $cocktailSlug): CocktailResource
    {
        $bar = Bar::where('slug', $barId)->orWhere('id', $barId)->firstOrFail();
        if (!$bar->isPublic()) {
            abort(404);
        }

        $cocktail = Cocktail::where(function ($query) use ($cocktailSlug) {
            $query->where('slug', $cocktailSlug)
                ->orWhere('public_id', $cocktailSlug);
        })
            ->where('bar_id', $bar->id)
            ->with('ingredients.ingredient', 'ingredients.substitutes.ingredient', 'images', 'tags', 'utensils')
            ->firstOrFail();

        return new CocktailResource($cocktail);
    }

    #[OA\Operation\Get(path: '/public/links/cocktails/{publicId}', tags: ['Public'], operationId: 'showPublicCocktail', description: 'Show public information about cocktail via it\'s public ID.', summary: 'Show public cocktail', parameters: [
        new OA\Parameter(name: 'publicId', in: 'path', required: true, description: 'Public ID of cocktail', schema: new OA\Schema(type: 'string')),
    ], security: [])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(CocktailResource::class),
    ])]
    #[BAO\NotFoundResponse]
    public function showPublicLinkCocktail(string $publicId): CocktailResource
    {
        $cocktail = Cocktail::where('public_id', $publicId)
            ->with('ingredients.ingredient', 'ingredients.substitutes.ingredient', 'images', 'tags', 'utensils')
            ->firstOrFail();

        return new CocktailResource($cocktail);
    }
}
