<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Illuminate\Http\Request;
use OpenApi\Attributes as OAT;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Knowledge\KnowledgeEdits;
use Kami\Cocktail\Knowledge\PreparationStep;
use Kami\Cocktail\Http\Resources\CocktailResource;
use Kami\Cocktail\Http\Resources\IngredientResource;

final class KnowledgeController extends Controller
{
    #[OAT\Patch(
        path: '/cocktails/{id}/knowledge',
        tags: ['Cocktails'],
        operationId: 'editCocktailKnowledge',
        summary: 'Correct the bar’s Chinese text, difficulty or preparation steps',
        description: 'Omitted sections are retained. Send null for a section to revert to automatic generation. Steps must account for the recipe exactly, in any order.',
        parameters: [new BAO\Parameters\BarIdHeaderParameter(), new BAO\Parameters\DatabaseIdParameter()],
        requestBody: new OAT\RequestBody(required: true, content: new OAT\JsonContent(type: 'object', properties: [
            new OAT\Property(property: 'difficulty', type: ['integer', 'null'], enum: [1, 2, 3, null]),
            new OAT\Property(property: 'steps', oneOf: [
                new OAT\Schema(type: 'array', items: new OAT\Items(ref: PreparationStep::class)),
                new OAT\Schema(type: 'null'),
            ]),
            new OAT\Property(property: 'zh', type: BAO\Schemas\CocktailTranslation::class, nullable: true),
        ])),
    )]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(CocktailResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function cocktail(Request $request, int $id, KnowledgeSync $sync): CocktailResource
    {
        $model = Cocktail::query()->filterByBar()->findOrFail($id);
        abort_if($request->user()->cannot('edit', $model), 403);
        KnowledgeEdits::apply($model, KnowledgeEdits::validate($request->all(), cocktail: true));
        $model->updated_user_id = $request->user()->id;
        $model->updated_at = now();
        $sync->cocktail($model);
        $model->searchable();

        return new CocktailResource($model->loadMissing(['glass', 'method', 'utensils', 'images', 'tags', 'ingredients.substitutes.ingredient']));
    }

    #[OAT\Patch(
        path: '/ingredients/{id}/knowledge',
        tags: ['Ingredients'],
        operationId: 'editIngredientKnowledge',
        summary: 'Correct Chinese ingredient text in a single bar',
        description: 'Send null to reset the translation to the catalog entry. Other source fields remain untouched.',
        parameters: [new BAO\Parameters\BarIdHeaderParameter(), new BAO\Parameters\DatabaseIdParameter()],
        requestBody: new OAT\RequestBody(required: true, content: new OAT\JsonContent(type: 'object', properties: [
            new OAT\Property(property: 'zh', type: BAO\Schemas\IngredientTranslation::class, nullable: true),
        ])),
    )]
    #[BAO\SuccessfulResponse(content: [new BAO\WrapObjectWithData(IngredientResource::class)])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function ingredient(Request $request, int $id, KnowledgeSync $sync): IngredientResource
    {
        $model = Ingredient::query()->filterByBar()->findOrFail($id);
        abort_if($request->user()->cannot('edit', $model), 403);
        KnowledgeEdits::apply($model, KnowledgeEdits::validate($request->all(), cocktail: false));
        $model->updated_user_id = $request->user()->id;
        $model->updated_at = now();
        $sync->ingredientAndRecipes($model);

        return new IngredientResource($model);
    }
}
