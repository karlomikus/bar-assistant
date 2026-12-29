<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kami\Cocktail\Models\Tag;
use Kami\Cocktail\OpenAPI as BAO;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Database\Eloquent\Builder;
use Kami\Cocktail\Http\Requests\TagRequest;
use Kami\Cocktail\Http\Resources\TagResource;
use Illuminate\Http\Resources\Json\JsonResource;

class TagController extends Controller
{
    #[OA\Operation\Get(path: '/tags', tags: ['Tag'], operationId: 'listTags', description: 'Show a list of tags in a bar', summary: 'List tags', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(TagResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function index(): JsonResource
    {
        $tags = Tag::orderBy('name')
            ->addSelect([
                'cocktails_count' => Cocktail::query()
                    ->selectRaw('count(*)')
                    ->join('cocktail_tag', 'cocktails.id', '=', 'cocktail_tag.cocktail_id')
                    ->whereColumn('tags.id', 'cocktail_tag.tag_id')
                    ->where('cocktails.bar_id', bar()->id)
            ])
            ->filterByBar()
            ->get();

        return TagResource::collection($tags);
    }

    #[OA\Operation\Get(path: '/tags/{id}', tags: ['Tag'], operationId: 'showTag', description: 'Show a single tag', summary: 'Show tag', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(TagResource::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function show(Request $request, int $id): JsonResource
    {
        $tag = Tag::withCount([
            'cocktails' => static fn (Builder $query): Builder => $query->whereColumn('cocktails.bar_id', 'tags.bar_id'),
        ])->findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('show', $tag)) {
            abort(403);
        }

        return new TagResource($tag);
    }

    #[OA\Operation\Post(path: '/tags', tags: ['Tag'], operationId: 'saveTag', description: 'Create a new tag', summary: 'Create tag', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\TagRequest::class),
        ]
    ))]
    #[OA\Response(response: 201, description: 'Successful response', headers: [
        new OA\Header(header: 'Location', description: 'URL of the new resource', schema: new OA\Schema(type: 'string', format: 'uri-reference')),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function store(TagRequest $request): Response
    {
        $user = $request->user();
        if ($user === null || $user->cannot('create', Tag::class)) {
            abort(403);
        }

        $tagRequest = BAO\Schemas\TagRequest::fromLaravelRequest($request);

        $tag = new Tag();
        $tag->name = $tagRequest->name;
        $tag->bar_id = bar()->id;
        $tag->save();

        return new Response(status: 201, headers: ['Location' => route('tags.show', $tag->id, false)]);
    }

    #[OA\Operation\Put(path: '/tags/{id}', tags: ['Tag'], operationId: 'updateTag', description: 'Update a single tag', summary: 'Update tag', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ], requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\TagRequest::class),
        ]
    ))]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    #[BAO\ValidationFailedResponse]
    public function update(TagRequest $request, int $id): Response
    {
        $tag = Tag::findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('edit', $tag)) {
            abort(403);
        }

        $tagRequest = BAO\Schemas\TagRequest::fromLaravelRequest($request);
        $tag->name = $tagRequest->name;
        $tag->save();

        $cocktailIds = DB::table('cocktail_tag')->select('cocktail_id')->where('tag_id', $tag->id)->pluck('cocktail_id');
        if (!empty(config('scout.driver'))) {
            Cocktail::find($cocktailIds)->each(fn ($cocktail) => $cocktail->searchable());
        }

        return new Response(status: 204);
    }

    #[OA\Operation\Delete(path: '/tags/{id}', tags: ['Tag'], operationId: 'deleteTag', description: 'Delete a single tag', summary: 'Delete tag', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(Request $request, int $id): Response
    {
        $tag = Tag::findOrFail($id);
        $user = $request->user();

        if ($user === null || $user->cannot('delete', $tag)) {
            abort(403);
        }

        $cocktailIds = DB::table('cocktail_tag')->select('cocktail_id')->where('tag_id', $id)->pluck('cocktail_id');
        $tag->delete();
        if (!empty(config('scout.driver'))) {
            Cocktail::find($cocktailIds)->each(fn ($cocktail) => $cocktail->searchable());
        }

        return new Response(null, 204);
    }
}
