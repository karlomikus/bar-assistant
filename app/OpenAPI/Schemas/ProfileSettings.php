<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;

#[OA\Schema()]
class ProfileSettings
{
    #[OA\Property(property: 'language', schema: new OA\Schema(type: 'string', nullable: true, maxLength: 255))]
    public ?string $language = null;
    #[OA\Property(property: 'theme', schema: new OA\Schema(type: 'string', nullable: true, maxLength: 255))]
    public ?string $theme = null;

    /**
     * @return array{language: ?string, theme: ?string}
     */
    public function toArray(): array
    {
        return [
            'language' => $this->language,
            'theme' => $this->theme,
        ];
    }
}
