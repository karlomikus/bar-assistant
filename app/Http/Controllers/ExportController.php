<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use DateTimeImmutable;
use OpenApi\Spec as OA;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\Export;
use Kami\Cocktail\OpenAPI as BAO;
use Kami\Cocktail\Jobs\StartTypedExport;
use Kami\Cocktail\External\ExportTypeEnum;
use BarAssistant\Domain\Export\FileTokenService;
use Illuminate\Http\Resources\Json\JsonResource;
use Kami\Cocktail\External\ForceUnitConvertEnum;
use Kami\Cocktail\Http\Resources\ExportResource;
use BarAssistant\Application\Export\ExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use BarAssistant\Application\Export\DTO\CreateExportRequest;

class ExportController extends Controller
{
    #[OA\Operation\Get(path: '/exports', tags: ['Exports'], operationId: 'listExports', description: 'Show a list of all generated exports in a bar', summary: 'List exports')]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapItemsWithData(ExportResource::class),
    ])]
    public function index(Request $request): JsonResource
    {
        $exports = Export::orderBy('created_at', 'desc')
            ->where('created_user_id', $request->user()->id)
            ->with('bar')
            ->get();

        return ExportResource::collection($exports);
    }

    #[OA\Operation\Post(path: '/exports', tags: ['Exports'], operationId: 'saveExport', description: 'Start a new export process', summary: 'Create export', requestBody: new OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType\Json(ref: BAO\Schemas\ExportRequest::class),
        ]
    ))]
    #[OA\Response(response: 202, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\RateLimitResponse]
    public function store(ExportService $exportService, Request $request): Response
    {
        $bar = Bar::findOrFail((int) $request->post('bar_id'));

        if ($request->user()->cannot('createExport', $bar)) {
            abort(403);
        }

        $type = ExportTypeEnum::tryFrom($request->input('type', 'schema'));
        $units = ForceUnitConvertEnum::tryFrom($request->input('units', 'none'));

        $result = $exportService->createExport(new CreateExportRequest(
            barId: $bar->id,
            userId: $request->user()->id,
            filename: Export::generateFilename($type->getFilenameContext()),
        ));

        StartTypedExport::dispatch($bar->id, $type, $result->id, $result->filename, $units);

        return new Response(status: 202);
    }

    #[OA\Operation\Delete(path: '/exports/{id}', tags: ['Exports'], operationId: 'deleteExport', description: 'Delete a specific export', summary: 'Delete export', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[OA\Response(response: 204, description: 'Successful response')]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function delete(ExportService $exportService, Request $request, int $id): Response
    {
        $export = Export::findOrFail($id);

        if ($request->user()->cannot('delete', $export)) {
            abort(403);
        }

        $exportService->deleteExport($export->id);

        return new Response(null, 204);
    }

    #[OA\Operation\Get(path: '/exports/{id}/download', tags: ['Exports'], operationId: 'downloadExport', description: 'Download a specific export', summary: 'Download export', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
        new OA\Parameter(name: 't', in: 'query', description: 'Token', required: true, schema: new OA\Schema(type: 'string')),
        new OA\Parameter(name: 'e', in: 'query', description: 'Timestamp', required: true, schema: new OA\Schema(type: 'string')),
    ], security: [])]
    #[BAO\SuccessfulResponse(content: [
        new OA\MediaType(mediaType: 'application/octet-stream', example: 'binary'),
    ])]
    #[BAO\NotFoundResponse]
    public function download(Request $request, int $id): BinaryFileResponse
    {
        $export = Export::findOrFail($id);
        $date = DateTimeImmutable::createFromFormat('U', $request->query('e'));
        if ($date === false) {
            abort(404);
        }

        $fileTokenService = new FileTokenService((string) config('app.key'));

        if (!$fileTokenService->check($request->query('t'), $id, $export->filename, $date)) {
            abort(404);
        }

        return response()->download($export->getFullPath());
    }

    #[OA\Operation\Post(path: '/exports/{id}/download', tags: ['Exports'], operationId: 'generateExportDownloadLink', summary: 'Generate link', description: 'Generates a publicly accessible download link for the export. The link will be valid for 1 minute by default.', parameters: [
        new BAO\Parameters\DatabaseIdParameter(),
    ])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(BAO\Schemas\FileDownloadLink::class),
    ])]
    #[BAO\NotAuthorizedResponse]
    #[BAO\NotFoundResponse]
    public function generateDownloadLink(Request $request, int $id): \Illuminate\Http\JsonResponse
    {
        $export = Export::findOrFail($id);

        if ($request->user()->cannot('download', $export)) {
            abort(403);
        }

        if ($export->is_done === false) {
            abort(400, 'Export still in progress');
        }

        $fileTokenService = new FileTokenService((string) config('app.key'));

        $expires = new DateTimeImmutable('+1 hour');
        $token = $fileTokenService->generate($export->id, $export->filename, $expires);

        return response()->json([
            'data' => [
                'url' => route('exports.download', ['id' => $export->id, 't' => $token, 'e' => $expires->getTimestamp()], false),
                'token' => $token,
                'expires' => $expires->format(DateTimeImmutable::ATOM),
            ]
        ]);
    }
}
