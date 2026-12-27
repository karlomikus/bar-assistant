<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Controllers;

use Throwable;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OAT;
use Laravel\Scout\EngineManager;
use Symfony\Component\Yaml\Yaml;
use Illuminate\Http\JsonResponse;
use Kami\Cocktail\OpenAPI as BAO;
use Illuminate\Support\Facades\App;
use Kami\Cocktail\GenAI\AiProviders;
use Illuminate\Support\Facades\Storage;
use Kami\Cocktail\Services\VersionCheckService;
use Kami\Cocktail\Services\Image\StarterMediaCatalogService;

class ServerController extends Controller
{
    #[OAT\Get(path: '/server/version', tags: ['Server'], operationId: 'showServerVersion', description: 'Show server status and information', summary: 'Show information', security: [[]])]
    #[BAO\SuccessfulResponse(content: [
        new BAO\WrapObjectWithData(BAO\Schemas\ServerVersion::class),
    ])]
    public function version(VersionCheckService $versionCheckService): JsonResponse
    {
        $searchHost = null;
        $searchVersion = null;
        if (config('scout.driver') === 'meilisearch') {
            /** @var \Meilisearch\Client */
            $meilisearch = resolve(EngineManager::class)->engine();

            $searchHost = config('scout.meilisearch.host');
            $searchVersion = $meilisearch->version()['pkgVersion'];
        }

        $githubReleaseVersion = $versionCheckService->getLatestVersion();

        $latestCatalogVersion = null;
        try {
            $latestCatalogVersion = resolve(StarterMediaCatalogService::class)->releaseVersion(Storage::disk('data-files'));
        } catch (Throwable) {
            // Catalog release manifest is not available on this instance
        }

        return response()->json([
            'data' => [
                'version' => config('bar-assistant.version'),
                'latest_version' => $githubReleaseVersion,
                'is_latest' => $versionCheckService->isLatest($githubReleaseVersion, config('bar-assistant.version')),
                'latest_catalog_version' => $latestCatalogVersion,
                'type' => config('app.env'),
                'search_host' => $searchHost,
                'search_version' => $searchVersion,
                'is_password_login_enabled' => config('bar-assistant.enable_password_login') === true,
                'is_ai_enabled' => AiProviders::isEnabled(AiProviders::FEATURE_TEXT),
                'is_ai_image_enabled' => AiProviders::isEnabled(AiProviders::FEATURE_IMAGES),
                'is_ai_classification_enabled' => AiProviders::isEnabled(AiProviders::FEATURE_CLASSIFICATION),
            ]
        ]);
    }

    public function documentation(Request $request): View
    {
        $zh = $request->query('lang', app()->isLocale('zh_CN') ? 'zh-CN' : 'en') === 'zh-CN';
        app()->setLocale($zh ? 'zh_CN' : 'en');
        $spec = Yaml::parse($this->openApi()->getContent());

        return view('reference', [
            'zh' => $zh,
            'spec' => $spec,
            'titles' => $zh ? __('endpoints') : [],
        ]);
    }

    public function openApi(): Response
    {
        $spec = file_get_contents(base_path('docs/openapi-generated.yaml'));
        if ($spec === false) {
            abort(404);
        }

        if (!App::environment('production')) {
            $spec = str_replace('{{VERSION}}', 'develop', $spec);
        }

        if (request()->getHost() === 'api.barassistant.app') {
            $spec = str_replace('{{VERSION}}', 'cloud', $spec);
        }

        return response(
            $spec,
            200,
            ['Content-Type' => 'application/x-yaml']
        );
    }
}
