<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Filters;

use Kami\Cocktail\Models\Ingredient;
use Illuminate\Database\Eloquent\Builder;
use Spatie\QueryBuilder\Includes\IncludeInterface;

/** @implements IncludeInterface<Ingredient> */
final class IncludeSubstitutes implements IncludeInterface
{
    public function __invoke(Builder $query, string $include): void
    {
        $query->with('substituteOptions.ingredient', 'cocktailIngredientSubstitutes.cocktailIngredient.ingredient');
    }
}
