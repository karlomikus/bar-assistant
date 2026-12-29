<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Kami\RecipeUtils\UnitConverter\Units;
use Kami\Cocktail\External\BarOptionsEnum;

#[OA\Schema(required: ['name'])]
class BarRequest
{
    #[OA\Property(schema: new OA\Schema(example: 'Bar name'))]
    public string $name;
    #[OA\Property(schema: new OA\Schema(example: 'A short subtitle of a bar'))]
    public ?string $subtitle = null;
    #[OA\Property(schema: new OA\Schema(example: 'Bar description'))]
    public ?string $description = null;
    #[OA\Property(schema: new OA\Schema(example: 'bar-name-1'))]
    public ?string $slug = null;
    #[OA\Property(property: 'default_units', schema: new OA\Schema(example: 'ml', type: 'string', enum: ['ml', 'cl', 'oz'], description: 'Used only as a setting for client apps.'))]
    public ?string $defaultUnits = null;
    #[OA\Property(property: 'default_currency', schema: new OA\Schema(example: 'EUR', description: 'ISO 4217 format of currency. Used only as a setting for client apps.'))]
    public ?string $defaultCurrency = null;
    #[OA\Property(property: 'standard_drink_region', schema: new OA\Schema(type: 'string', enum: ['us', 'uk'], example: 'uk', description: 'Convention used to express the alcohol content of cocktails. `uk` for UK alcohol units, `us` for US standard drinks. Default `uk`.'))]
    public ?string $standardDrinkRegion = null;
    #[OA\Property(property: 'enable_invites', schema: new OA\Schema(description: 'Enable users with invite code to join this bar. Default `false`.'))]
    public bool $invitesEnabled = false;
    #[OA\Property(schema: new OA\Schema(description: 'List of data that the bar will start with. Cocktails cannot be imported without ingredients.'))]
    public ?BarOptionsEnum $options = null;
    /** @var array<int> */
    #[OA\Property(schema: new OA\Schema(items: new OA\Schema\Items(type: 'integer'), description: 'Existing image ids'))]
    public array $images = [];
    #[OA\Property(property: 'is_public', schema: new OA\Schema(description: 'Allow public access to bar recipes. Default `false`.'))]
    public bool $isPublic = false;

    public static function fromLaravelRequest(Request $request): self
    {
        $inviteEnabled = (bool) $request->post('enable_invites', '0');

        $result = new self();

        $result->options = BarOptionsEnum::tryFrom($request->input('options', ''));
        $result->name = $request->input('name');
        $result->subtitle = $request->input('subtitle');
        $result->description = $request->input('description');
        $result->invitesEnabled = $inviteEnabled;
        $result->isPublic = $request->boolean('is_public', false);
        if ($request->input('slug')) {
            $slug = Str::slug($request->input('slug'));
            if ($slug !== '') {
                $result->slug = $slug;
            }
        }

        if ($defaultUnits = $request->input('default_units')) {
            $result->defaultUnits = Units::tryFrom($defaultUnits)?->value;
        }

        if ($defaultCurrency = $request->input('default_currency')) {
            $result->defaultCurrency = $defaultCurrency;
        }

        if ($standardDrinkRegion = $request->input('standard_drink_region')) {
            $result->standardDrinkRegion = $standardDrinkRegion;
        }

        $result->images = array_map(intval(...), $request->input('images', []));

        return $result;
    }
}
