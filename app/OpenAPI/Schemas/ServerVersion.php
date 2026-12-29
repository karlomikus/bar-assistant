<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema(required: ['version', 'type', 'search_host', 'search_version', 'latest_version', 'latest_catalog_version', 'is_latest', 'is_password_login_enabled', 'is_ai_enabled', 'is_ai_image_enabled', 'is_ai_classification_enabled'])]
class ServerVersion
{
    #[OA\Property(schema: new OA\Schema(example: '1.0.0', description: 'Version of the server'))]
    public string $version;
    #[OA\Property(schema: new OA\Schema(example: '3.1.0', description: 'Latest version available on GitHub'))]
    public string $latest_version;
    #[OA\Property(property: 'latest_catalog_version', schema: new OA\Schema(example: '2026.08.21', nullable: true, description: 'Latest released version of the default datapack catalog, or null when not available'))]
    public ?string $latestCatalogVersion = null;
    #[OA\Property(schema: new OA\Schema(example: true, description: 'Whether the server is running the latest version'))]
    public bool $is_latest;
    #[OA\Property(schema: new OA\Schema(example: 'production', description: 'Environment the server is running in'))]
    public string $type;
    #[OA\Property(property: 'search_host', schema: new OA\Schema(example: 'https://search.example.com'))]
    public string $searchHost;
    #[OA\Property(property: 'search_version', schema: new OA\Schema(example: '1.2.0', description: 'Version of the search engine'))]
    public string $searchVersion;
    #[OA\Property(property: 'is_password_login_enabled', schema: new OA\Schema(example: true, description: 'Whether password login is enabled'))]
    public bool $isPasswordLoginEnabled;
    #[OA\Property(property: 'is_ai_enabled', schema: new OA\Schema(example: true, description: 'Whether AI features are enabled'))]
    public bool $isAiEnabled;
    #[OA\Property(property: 'is_ai_image_enabled', schema: new OA\Schema(example: true, description: 'Whether image AI features are enabled'))]
    public bool $isAiImageEnabled;
    #[OA\Property(property: 'is_ai_classification_enabled', schema: new OA\Schema(example: true, description: 'Whether AI classification features (e.g. ingredient taste descriptors) are enabled'))]
    public bool $isAiClassificationEnabled;
}
