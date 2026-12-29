<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Throwable;
use OpenApi\Spec as OA;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Scraper\Manager;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Storage;
use Kami\Cocktail\External\Model\Schema;
use Illuminate\Support\Facades\Validator;
use Kami\Cocktail\External\Import\FromSchema;
use Kami\Cocktail\Http\Requests\ImportRequest;
use Kami\Cocktail\Http\Requests\ScrapeRequest;
use Kami\Cocktail\Jobs\StartIngredientCSVImport;
use Kami\Cocktail\External\Import\DuplicateActionsEnum;

class ImportController extends Controller
{
    #[OA\Operation\Post(path: '/import/cocktail', tags: ['Import'], operationId: 'importCocktail', summary: 'Import recipe', description: 'Import a recipe from a JSON structure that follows Bar Assistant recipe JSON schema v4: https://barassistant.app/cocktail-04.schema.json', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(type: 'object', properties: [
                new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', description: 'Valid JSON structure to import.')),
                new OA\Property(property: 'duplicate_actions', schema: new OA\Schema(ref: DuplicateActionsEnum::class, example: 'none', description: 'How to handle duplicates. Cocktails are matched by lowercase name.')),
            ]),
        ]
    ))]
    #[OA\Response(response: 201, description: 'Successful response', headers: [
        new OA\Header(header: 'Location', description: 'URL of the new resource', schema: new OA\Schema(type: 'string')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\RateLimitResponse]
    public function cocktail(FromSchema $importer, ImportRequest $request): Response
    {
        if ($request->user()->cannot('create', Cocktail::class)) {
            abort(403);
        }

        $source = $request->input('source');
        $duplicateAction = $request->enum('duplicate_actions', DuplicateActionsEnum::class);

        if (!is_array($source)) {
            $source = json_decode((string) $source, true, flags: JSON_THROW_ON_ERROR);
        }

        $schema = Schema::fromSchema4Array($source);
        $cocktail = $importer->process(bar()->id, $request->user()->id, $schema, $duplicateAction);

        return new Response(status: 201, headers: ['Location' => route('cocktails.show', $cocktail->id, false)]);
    }

    #[OA\Operation\Post(path: '/import/scrape', tags: ['Import'], operationId: 'scrapeRecipe', summary: 'Scrape recipe', description: 'Try to scrape a recipe from a website. Most of the well known recipe websites should work. Data returned is a valid JSON schema that you can import using import cocktail endpoint.', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(type: 'object', properties: [
                new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', example: 'https://www.example.com/recipe-url')),
                new OA\Property(property: 'html_content', schema: new OA\Schema(type: 'string', nullable: true, example: '<p>HTML content</p>')),
            ], required: ['source']),
        ]
    ))]
    #[BAO\SuccessfulResponse(content: [
        new OA\MediaType\Json(type: 'object', properties: [
            new OA\Property(property: 'data', schema: new OA\Schema(type: 'object', properties: [
                new OA\Property(property: 'schema_version', schema: new OA\Schema(type: 'string', example: 'schema4')),
                new OA\Property(property: 'schema', schema: new OA\Schema(ref: Schema::SCHEMA_URL)),
                new OA\Property(property: 'scraper_meta', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(type: 'object', properties: [
                    new OA\Property(property: 'ingredient_name', schema: new OA\Schema(type: 'string')),
                    new OA\Property(property: 'source', schema: new OA\Schema(type: 'string')),
                ], required: ['ingredient_name', 'source']))),
            ], required: ['schema_version', 'schema', 'scraper_meta'])),
        ], required: ['data']),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function scrape(ScrapeRequest $request): JsonResponse
    {
        if ($request->user()->cannot('create', Cocktail::class)) {
            abort(403);
        }

        $content = $request->input('html_content', null);

        try {
            $scraper = Manager::scrape($request->input('source'), $content);
            $dataToImport = $scraper->toArray();
        } catch (Throwable $e) {
            abort(400, $e->getMessage());
        }

        return response()->json([
            'data' => $dataToImport,
        ]);
    }

    #[OA\Operation\Post(path: '/import/ingredients', tags: ['Import'], operationId: 'importIngredients', summary: 'Import ingredients', description: 'Import ingredients from a CSV source', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType(mediaType: 'text/csv'),
            new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(type: 'object', required: ['source'], properties: [
                new OA\Property(property: 'source', schema: new OA\Schema(type: 'string', format: 'binary', description: 'CSV file')),
            ])),
        ]
    ))]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    public function ingredients(Request $request): JsonResponse
    {
        if ($request->user()->cannot('bulkImport', Ingredient::class)) {
            abort(403);
        }

        if ($request->hasFile('source')) {
            Validator::make($request->all(), [
                'source' => 'required|file|mimes:csv|max:1048576',
            ])->validate();

            $file = $request->source->store('', 'temp');
        } else {
            $file = Str::random(10) . '.csv';
            $csv = $request->getContent();
            if (!Storage::disk('temp')->put($file, $csv)) {
                abort(500, 'Unable to store uploaded file');
            }
        }

        StartIngredientCSVImport::dispatch(bar()->id, $request->user()->id, $file);

        return response()->json(status: 204);
    }
}
