<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Models\TasteDescriptor;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\Http\Resources\TasteDescriptorResource;

class TasteDescriptorController extends Controller
{
    #[OA\Operation\Get(path: '/taste-descriptors', tags: ['Taste Descriptors'], operationId: 'listTasteDescriptors', description: 'List application-managed taste descriptors', summary: 'List taste descriptors', parameters: [
        new BAO\Parameters\BarIdHeaderParameter(),
        new OA\Parameter(name: 'filter', in: 'query', description: 'Filter descriptors by attributes.', explode: true, style: 'deepObject', schema: new OA\Schema(type: 'object', properties: [
            new OA\Property(property: 'name', schema: new OA\Schema(type: 'string', description: 'Filter by descriptor name (case-insensitive partial match)')),
            new OA\Property(property: 'group', schema: new OA\Schema(type: 'string', enum: ['taste', 'family', 'flavor', 'mouthfeel', 'body', 'finish', 'profile'], description: 'Filter by taxonomy group')),
        ])),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new OA\MediaType\Json(properties: [
            new OA\Property(property: 'data', schema: new OA\Schema(type: 'array', items: new OA\Schema\Items(ref: TasteDescriptorResource::class))),
        ]),
    ])]
    #[BAO\NotAuthorizedResponse]
    public function index(Request $request): JsonResource
    {
        $query = TasteDescriptor::query();

        $name = $request->input('filter.name');
        if (is_string($name) && $name !== '') {
            $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($name) . '%']);
        }

        $group = $request->input('filter.group');
        if (is_string($group) && $group !== '') {
            $query->where('group', $group);
        }

        $descriptors = $query->orderBy('group')->orderByRaw('LOWER(name) ASC')->get();

        return TasteDescriptorResource::collection($descriptors);
    }
}
