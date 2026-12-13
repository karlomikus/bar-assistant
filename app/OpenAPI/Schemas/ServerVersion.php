<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Attributes as OAT;

#[OAT\Schema(required: ['version', 'type', 'search_host', 'search_version', 'latest_version', 'latest_catalog_version', 'is_latest', 'is_password_login_enabled', 'is_ai_enabled', 'is_ai_image_enabled', 'is_ai_classification_enabled'])]
class ServerVersion
{
    #[OAT\Property(example: '1.0.0', description: 'Version of the server')]
    public string $version;
    #[OAT\Property(example: '3.1.0', description: 'Latest version available on GitHub')]
    public string $latest_version;
    #[OAT\Property(property: 'latest_catalog_version', example: '2026.08.21', nullable: true, description: 'Latest released version of the default datapack catalog, or null when not available')]
    public ?string $latestCatalogVersion = null;
    #[OAT\Property(example: true, description: 'Whether the server is running the latest version')]
    public bool $is_latest;
    #[OAT\Property(example: 'production', description: 'Environment the server is running in')]
    public string $type;
    #[OAT\Property(property: 'search_host', example: 'https://search.example.com')]
    public string $searchHost;
    #[OAT\Property(property: 'search_version', example: '1.2.0', description: 'Version of the search engine')]
    public string $searchVersion;
    #[OAT\Property(property: 'is_password_login_enabled', example: true, description: 'Whether password login is enabled')]
    public bool $isPasswordLoginEnabled;
    #[OAT\Property(property: 'is_ai_enabled', example: true, description: 'Whether AI features are enabled')]
    public bool $isAiEnabled;
    #[OAT\Property(property: 'is_ai_image_enabled', example: true, description: 'Whether image AI features are enabled')]
    public bool $isAiImageEnabled;
    #[OAT\Property(property: 'is_ai_classification_enabled', example: true, description: 'Whether AI classification features (e.g. ingredient taste descriptors) are enabled')]
    public bool $isAiClassificationEnabled;
}
