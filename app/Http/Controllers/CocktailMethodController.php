<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\CocktailMethod;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Http\Requests\CocktailMethodRequest;
use Kami\Cocktail\Http\Resources\CocktailMethodResource;
use Kami\Cocktail\Http\Filters\CocktailMethodQueryFilter;
use BarAssistant\Application\Cocktail\CocktailMethodService;
use BarAssistant\Application\Cocktail\DTO\CreateCocktailMethod;
use BarAssistant\Application\Cocktail\DTO\UpdateCocktailMethod;

class CocktailMethodController extends Controller
{
    #[OA\Operation\Get(path: '/cocktail-methods', tags: ['Cocktail method'], operationId: 'listCocktailMethods', description: 'Show a list of all cocktail methods in a bar', summary: 'List methods', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
        new OA\Parameter(name: 'filter', in: 'query', description: 'Filter by attributes', explode: true, style: 'deepObject', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string')),
        ])),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(CocktailMethodResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function index(): JsonResource
    {
        $methods = new CocktailMethodQueryFilter()->get();

        return CocktailMethodResource::collection($methods);
    }

    #[OA\Operation\Get(path: '/cocktail-methods/{id}', tags: ['Cocktail method'], operationId: 'showCocktailMethod', description: 'Show a specific cocktail method', summary: 'Show method', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(CocktailMethodResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(Request $request, int $id): JsonResource
    {
        $method = CocktailMethod::withCount('cocktails')->findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('show', $method)) {
            abort(403);
        }

        return new CocktailMethodResource($method);
    }

    #[OA\Operation\Post(path: '/cocktail-methods', tags: ['Cocktail method'], operationId: 'saveCocktailMethod', description: 'Create a new cocktail method', summary: 'Create method', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\CocktailMethodRequest::class),
        ]
    ))]
    #[BAO\SuccessfulResponse(response: 201, headers: [
        new OA\Header(header: 'Location', description: 'URL of the new resource', schema: new OA\Schema(type: 'string', format: 'uri-reference')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\ValidationFailedResponse]
    public function store(CocktailMethodService $cocktailMethodService, CocktailMethodRequest $request): Response
    {
        $user = $request->user();
        if ($user === null || $user->cannot('create', CocktailMethod::class)) {
            abort(403);
        }

        $methodRequest = BAO\Schemas\CocktailMethodRequest::fromLaravelRequest($request);

        $methodResult = $cocktailMethodService->createCocktailMethod(new CreateCocktailMethod(
            barId: bar()->id,
            name: $methodRequest->name,
            dilutionPercentage: $methodRequest->dilutionPercentage,
            description: $methodRequest->description,
        ));

        return new Response(status: 201, headers: ['Location' => route('cocktail-methods.show', $methodResult->id, false)]);
    }

    #[OA\Operation\Put(path: '/cocktail-methods/{id}', tags: ['Cocktail method'], operationId: 'updateCocktailMethod', description: 'Update a specific cocktail method', summary: 'Update method', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\CocktailMethodRequest::class),
        ]
    ))]
    #[BAO\SuccessfulResponse(response: 204)]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function update(CocktailMethodService $cocktailMethodService, int $id, CocktailMethodRequest $request): Response
    {
        $method = CocktailMethod::findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('edit', $method)) {
            abort(403);
        }

        $methodRequest = BAO\Schemas\CocktailMethodRequest::fromLaravelRequest($request);

        $cocktailMethodService->updateCocktailMethod(new UpdateCocktailMethod(
            id: $id,
            name: $methodRequest->name,
            dilutionPercentage: $methodRequest->dilutionPercentage,
            description: $methodRequest->description,
        ));

        return new Response(status: 204);
    }

    #[OA\Operation\Delete(path: '/cocktail-methods/{id}', tags: ['Cocktail method'], operationId: 'deleteCocktailMethod', description: 'Delete a specific cocktail method', summary: 'Delete method', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(response: 204)]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(CocktailMethodService $cocktailMethodService, Request $request, int $id): Response
    {
        $method = CocktailMethod::findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('delete', $method)) {
            abort(403);
        }

        $cocktailMethodService->deleteCocktailMethod($id);

        return new Response(status: 204);
    }
}
