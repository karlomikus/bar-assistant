<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OAT;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Support\Facades\Validator;
use Kami\Cocktail\Models\CocktailWorkshop;
use Kami\Cocktail\Rules\ResourceBelongsToBar;
use BarAssistant\Application\Workshop\WorkshopService;
use BarAssistant\Application\Workshop\DTO\SaveWorkshop;
use BarAssistant\Application\Workshop\WorkshopAnalyzer;
use Kami\Cocktail\Http\Requests\CocktailWorkshopRequest;
use BarAssistant\Application\Workshop\DTO\AnalyzeWorkshop;
use Kami\Cocktail\Http\Resources\CocktailWorkshopResource;
use Kami\Cocktail\Http\Requests\CocktailWorkshopAnalyzeRequest;
use Kami\Cocktail\Http\Requests\CocktailWorkshopIterationRequest;
use BarAssistant\Application\Workshop\DTO\WorkshopIngredientInput;
use Kami\Cocktail\Http\Resources\CocktailWorkshopAnalysisResource;
use Kami\Cocktail\OpenAPI\Schemas\CocktailWorkshopRequest as WorkshopRequestDTO;

final class CocktailWorkshopController extends Controller
{
    #[OAT\Get(path: '/cocktails/workshops', tags: ['Workshop'], operationId: 'listCocktailWorkshops', description: 'List all workshop drafts owned by the current bar member', summary: 'List workshop drafts', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapItemsWithData(CocktailWorkshopResource::class)])]
    #[BAO\NotAuthorizedResponse]
    public function index(Request $request): \Illuminate\Http\Resources\Json\AnonymousResourceCollection
    {
        $membership = $request->user()->getBarMembership(bar()->id);

        $workshops = CocktailWorkshop::query()
            ->withCount('iterations')
            ->with(['ingredients', 'promotedCocktail'])
            ->where('bar_id', bar()->id)
            ->where('bar_membership_id', $membership?->id)
            ->orderByDesc('updated_at')
            ->get();

        return CocktailWorkshopResource::collection($workshops);
    }

    #[OAT\Post(path: '/cocktails/workshops/analyze', tags: ['Workshop'], operationId: 'analyzeCocktailWorkshop', description: 'Stateless live analysis of an unsaved workshop draft: metrics, similar cocktails and co-occurrence ingredient suggestions', summary: 'Analyze workshop draft', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [new OAT\JsonContent(ref: BAO\Schemas\CocktailWorkshopAnalyzeRequest::class)]
    ))]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailWorkshopAnalysisResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\ValidationFailedResponse]
    public function analyze(WorkshopAnalyzer $analyzer, CocktailWorkshopAnalyzeRequest $request): CocktailWorkshopAnalysisResource
    {
        $analysis = $analyzer->analyze(new AnalyzeWorkshop(
            barId: bar()->id,
            ingredients: self::mapIngredientInputs($request),
            methodId: $request->filled('cocktail_method_id') ? $request->integer('cocktail_method_id') : null,
            glassId: $request->filled('glass_id') ? $request->integer('glass_id') : null,
            onlyBarShelfSuggestions: $request->boolean('only_bar_shelf'),
            similarLimit: $request->integer('similar_limit', 10),
            suggestionsLimit: $request->integer('suggestions_limit', 20),
        ));

        return new CocktailWorkshopAnalysisResource($analysis);
    }

    #[OAT\Post(path: '/cocktails/workshops', tags: ['Workshop'], operationId: 'saveCocktailWorkshop', description: 'Create a new workshop draft owned by the current bar member', summary: 'Create workshop draft', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [new OAT\JsonContent(ref: BAO\Schemas\CocktailWorkshopRequest::class)]
    ))]
    #[OAT\Response(response: 201, description: 'Successful response', headers: [
        new OAT\Header(header: 'Location', description: 'URL of the new resource', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\ValidationFailedResponse]
    public function store(WorkshopService $workshopService, CocktailWorkshopRequest $request): Response
    {
        if ($request->user()->cannot('create', CocktailWorkshop::class)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, bar()->id);

        $membership = $request->user()->getBarMembership(bar()->id);
        if ($membership === null) {
            abort(403);
        }

        $workshopDTO = WorkshopRequestDTO::fromIlluminateRequest($request);

        $workshopId = $workshopService->createWorkshop(new SaveWorkshop(
            barId: bar()->id,
            memberId: $membership->id,
            name: $workshopDTO->name,
            notes: $workshopDTO->notes,
            methodId: $workshopDTO->methodId,
            glassId: $workshopDTO->glassId,
            parentCocktailId: $workshopDTO->parentCocktailId,
            templateKey: $workshopDTO->templateKey,
            ingredients: $workshopDTO->ingredients,
        ));

        return new Response(status: 201, headers: ['Location' => route('workshops.show', $workshopId, false)]);
    }

    #[OAT\Get(path: '/cocktails/workshops/{id}', tags: ['Workshop'], operationId: 'getCocktailWorkshop', description: 'Show a specific workshop draft with ingredients, method, glass and iterations', summary: 'Show workshop draft', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailWorkshopResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(Request $request, int $id): CocktailWorkshopResource
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('show', $workshop)) {
            abort(403);
        }

        $workshop->load(['ingredients.ingredient', 'iterations', 'method', 'glass', 'parentCocktail', 'promotedCocktail']);

        return new CocktailWorkshopResource($workshop);
    }

    #[OAT\Put(path: '/cocktails/workshops/{id}', tags: ['Workshop'], operationId: 'updateCocktailWorkshop', description: 'Update a workshop draft metadata and ingredients', summary: 'Update workshop draft', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [new OAT\JsonContent(ref: BAO\Schemas\CocktailWorkshopRequest::class)]
    ))]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailWorkshopResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function update(WorkshopService $workshopService, CocktailWorkshopRequest $request, int $id): CocktailWorkshopResource
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('edit', $workshop)) {
            abort(403);
        }

        $this->validateBarScopedResources($request, $workshop->bar_id);

        $workshopDTO = WorkshopRequestDTO::fromIlluminateRequest($request);

        $workshopService->updateWorkshop($workshop->id, new SaveWorkshop(
            barId: $workshop->bar_id,
            memberId: $workshop->bar_membership_id,
            name: $workshopDTO->name,
            notes: $workshopDTO->notes,
            methodId: $workshopDTO->methodId,
            glassId: $workshopDTO->glassId,
            parentCocktailId: $workshopDTO->parentCocktailId,
            templateKey: $workshopDTO->templateKey,
            ingredients: $workshopDTO->ingredients,
        ));

        $workshop->refresh()->load(['ingredients.ingredient', 'iterations', 'method', 'glass', 'parentCocktail', 'promotedCocktail']);

        return new CocktailWorkshopResource($workshop);
    }

    #[OAT\Delete(path: '/cocktails/workshops/{id}', tags: ['Workshop'], operationId: 'deleteCocktailWorkshop', description: 'Delete a workshop draft and all of its trial iterations', summary: 'Delete workshop draft', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(Request $request, WorkshopService $workshopService, int $id): Response
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('delete', $workshop)) {
            abort(403);
        }

        $workshopService->deleteWorkshop($workshop->id);

        return new Response(null, 204);
    }

    #[OAT\Post(path: '/cocktails/workshops/{id}/iterations', tags: ['Workshop'], operationId: 'logCocktailWorkshopIteration', description: 'Log an immutable snapshot of the current draft spec as a new trial version', summary: 'Log workshop trial iteration', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [new OAT\JsonContent(ref: BAO\Schemas\CocktailWorkshopIterationRequest::class)]
    ))]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailWorkshopResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function storeIteration(Request $request, WorkshopService $workshopService, CocktailWorkshopIterationRequest $iterationRequest, int $id): CocktailWorkshopResource
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('edit', $workshop)) {
            abort(403);
        }

        $workshopService->logIteration(
            workshopId: $workshop->id,
            tastingNotes: $iterationRequest->input('tasting_notes'),
            rating: $iterationRequest->filled('rating') ? (float) $iterationRequest->input('rating') : null,
        );

        $workshop->refresh()->load(['ingredients.ingredient', 'iterations', 'method', 'glass', 'parentCocktail', 'promotedCocktail']);

        return new CocktailWorkshopResource($workshop);
    }

    #[OAT\Put(path: '/cocktails/workshops/{id}/iterations/{iterationId}', tags: ['Workshop'], operationId: 'updateCocktailWorkshopIteration', description: 'Update a trial iteration tasting notes or rating', summary: 'Update workshop trial iteration', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'iterationId', in: 'path', required: true, description: 'Iteration version', schema: new OAT\Schema(type: 'integer')),
    ], requestBody: new OAT\RequestBody(
        required: true,
        content: [new OAT\JsonContent(ref: BAO\Schemas\CocktailWorkshopIterationRequest::class)]
    ))]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailWorkshopResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function updateIteration(Request $request, WorkshopService $workshopService, CocktailWorkshopIterationRequest $iterationRequest, int $id, int $iterationId): CocktailWorkshopResource
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('edit', $workshop)) {
            abort(403);
        }

        $workshopService->updateIteration(
            workshopId: $workshop->id,
            version: $iterationId,
            tastingNotes: $iterationRequest->has('tasting_notes') ? $iterationRequest->input('tasting_notes') : null,
            rating: $iterationRequest->filled('rating') ? (float) $iterationRequest->input('rating') : null,
        );

        $workshop->refresh()->load(['ingredients.ingredient', 'iterations', 'method', 'glass', 'parentCocktail', 'promotedCocktail']);

        return new CocktailWorkshopResource($workshop);
    }

    #[OAT\Delete(path: '/cocktails/workshops/{id}/iterations/{iterationId}', tags: ['Workshop'], operationId: 'deleteCocktailWorkshopIteration', description: 'Delete a trial iteration from the workshop draft', summary: 'Delete workshop trial iteration', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OAT\Parameter(name: 'iterationId', in: 'path', required: true, description: 'Iteration version', schema: new OAT\Schema(type: 'integer')),
    ])]
    #[OAT\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function deleteIteration(Request $request, WorkshopService $workshopService, int $id, int $iterationId): Response
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('edit', $workshop)) {
            abort(403);
        }

        $workshopService->deleteIteration($workshop->id, $iterationId);

        return new Response(null, 204);
    }

    #[OAT\Post(path: '/cocktails/workshops/{id}/promote', tags: ['Workshop'], operationId: 'promoteCocktailWorkshop', description: 'Save the workshop draft as a real cocktail and link it back to the draft', summary: 'Promote workshop draft to cocktail', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OAT\Response(response: 201, description: 'Successful response', content: [
        new OAT\JsonContent(properties: [
            new OAT\Property(property: 'data', type: 'object', properties: [
                new OAT\Property(property: 'id', type: 'integer', example: 123),
                new OAT\Property(property: 'slug', type: 'string', example: 'my-negroni-riff-1'),
            ]),
        ]),
    ], headers: [
        new OAT\Header(header: 'Location', description: 'URL of the new cocktail', schema: new OAT\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function promote(Request $request, WorkshopService $workshopService, int $id): \Illuminate\Http\JsonResponse
    {
        $workshop = CocktailWorkshop::findOrFail($id);

        if ($request->user()->cannot('edit', $workshop)) {
            abort(403);
        }

        if ($request->user()->cannot('create', Cocktail::class)) {
            abort(403);
        }

        $cocktailResult = $workshopService->promoteToCocktail($workshop->id, (int) $request->user()->id);

        return response()->json(
            ['data' => ['id' => $cocktailResult->id, 'slug' => $cocktailResult->slug]],
            201,
            ['Location' => route('cocktails.show', $cocktailResult->slug, false)]
        );
    }

    private function validateBarScopedResources(CocktailWorkshopRequest $request, int $barId): void
    {
        Validator::make($request->all(), [
            'glass_id' => ['nullable', new ResourceBelongsToBar($barId, 'glasses')],
            'cocktail_method_id' => ['nullable', new ResourceBelongsToBar($barId, 'cocktail_methods')],
            'parent_cocktail_id' => ['nullable', new ResourceBelongsToBar($barId, 'cocktails')],
            'ingredients.*.ingredient_id' => [new ResourceBelongsToBar($barId, 'ingredients')],
        ])->validate();
    }

    /**
     * @return array<int, WorkshopIngredientInput>
     */
    private static function mapIngredientInputs(CocktailWorkshopAnalyzeRequest $request): array
    {
        $inputs = [];
        foreach ($request->post('ingredients', []) as $formIngredient) {
            $inputs[] = new WorkshopIngredientInput(
                ingredientId: ($formIngredient['ingredient_id'] ?? null) !== null ? (int) $formIngredient['ingredient_id'] : null,
                amount: (float) ($formIngredient['amount'] ?? 0),
                units: (string) ($formIngredient['units'] ?? 'ml'),
                sort: (int) ($formIngredient['sort'] ?? 0),
                optional: (bool) ($formIngredient['optional'] ?? false),
                note: $formIngredient['note'] ?? null,
            );
        }

        return $inputs;
    }
}
