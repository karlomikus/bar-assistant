<?php

declare(strict_types=1);

namespace Kami\Cocktail\OpenAPI\Schemas;

use OpenApi\Spec as OA;
use Kami\Cocktail\Http\Resources\IngredientBasicResource;

#[OA\Schema(description: 'Ingredient hierarchy')]
class IngredientHierarchy
{
    #[OA\Property(property: 'path_to_self', schema: new OA\Schema(example: 'Spirits > Gin', description: 'Path to the current ingredient from the root'))]
    public string $pathToSelf;

    #[OA\Property(property: 'parent_ingredient')]
    public ?IngredientBasicResource $parentIngredient = null;

    /** @var IngredientBasicResource[] */
    #[OA\Property()]
    public array $descendants = [];

    /** @var IngredientBasicResource[] */
    #[OA\Property()]
    public array $ancestors = [];

    #[OA\Property(property: 'root_ingredient_id', schema: new OA\Schema(description: 'Root ingredient ID'))]
    public ?string $rootIngredientId = null;
}
