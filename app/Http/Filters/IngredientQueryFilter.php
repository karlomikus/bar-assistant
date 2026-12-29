<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Filters;

use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Ingredient;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedInclude;
use Kami\Cocktail\Services\IngredientService;
use BarAssistant\Domain\Review\Recommendation;

/**
 * @extends \Spatie\QueryBuilder\QueryBuilder<Ingredient>
 */
final class IngredientQueryFilter extends QueryBuilder
{
    public function __construct(IngredientService $ingredientQuery)
    {
        parent::__construct(Ingredient::query());

        $barMembership = $this->request->user()->getBarMembership(bar()->id);

        $this
            ->allowedFilters([
                AllowedFilter::exact('id'),
                AllowedFilter::exact('catalog_id'),
                AllowedFilter::callback('parent_ingredient_id', function ($query, $value) use ($barMembership) {
                    if ($value === 'null') {
                        $query->onlyRootIngredients($barMembership->bar_id);
                    } else {
                        $query->where('parent_ingredient_id', $value);
                    }
                }),
                AllowedFilter::custom('name', new FilterNameSearch()),
                AllowedFilter::beginsWithStrict('name_exact', 'name'),
                AllowedFilter::exact('origin')->ignore(''),
                AllowedFilter::exact('distillery')->ignore(''),
                AllowedFilter::exact('created_user_id'),
                AllowedFilter::callback('on_shopping_list', function ($query, $value) use ($barMembership) {
                    if ($value === true) {
                        $query->onShoppingList($barMembership->id);
                    }
                }),
                AllowedFilter::callback('on_shelf', function ($query, $value) use ($barMembership) {
                    if ($value === true) {
                        $query->inUserShelf($barMembership->id);
                    }
                }),
                AllowedFilter::callback('bar_shelf', function ($query, $value) {
                    if ($value === true) {
                        $query->join('bar_ingredients', 'bar_ingredients.ingredient_id', '=', 'ingredients.id');
                    }
                }),
                AllowedFilter::callback('strength_min', function ($query, $value) {
                    $query->where('strength', '>=', $value);
                }),
                AllowedFilter::callback('strength_max', function ($query, $value) {
                    $query->where('strength', '<=', $value);
                }),
                AllowedFilter::callback('user_rating_min', function ($query, $value) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $query->where('user_rating', '>=', (float) $value);
                }),
                AllowedFilter::callback('average_rating_min', function ($query, $value) {
                    if ($value === null || $value === '') {
                        return;
                    }

                    // AVG() has no column affinity, so the bound value must be
                    // cast to REAL for SQLite to compare it numerically.
                    $query->whereRaw('"average_rating" >= CAST(? AS REAL)', [(float) $value]);
                }),
                AllowedFilter::callback('review_recommendation', function ($query, $value) {
                    $rawValues = is_array($value) ? $value : explode(',', (string) $value);

                    $values = [];
                    foreach ($rawValues as $rawValue) {
                        $recommendation = Recommendation::tryFrom(trim((string) $rawValue));
                        if ($recommendation !== null) {
                            $values[] = $recommendation->value;
                        }
                    }

                    if ($values === []) {
                        return;
                    }

                    $query->whereHas('ingredientReviews', fn ($q) => $q->whereIn('recommendation', $values));
                }),
                AllowedFilter::callback('taste_descriptor', function ($query, $value) {
                    $rawValues = is_array($value) ? $value : explode(',', (string) $value);

                    $names = [];
                    foreach ($rawValues as $rawValue) {
                        $name = mb_strtolower(trim((string) $rawValue));
                        if ($name !== '') {
                            $names[] = $name;
                        }
                    }

                    if ($names === []) {
                        return;
                    }

                    if ($this->getTasteDescriptorMatchMode() === 'all') {
                        foreach ($names as $name) {
                            $query->whereHas('tasteDescriptors', fn ($q) => $q->where(DB::raw('LOWER(TRIM(taste_descriptors.name))'), $name));
                        }

                        return;
                    }

                    $query->whereHas('tasteDescriptors', fn ($q) => $q->whereIn(DB::raw('LOWER(TRIM(taste_descriptors.name))'), $names));
                }),
                // Registered as a no-op so the request is not rejected as an invalid filter.
                // The value is read from the request inside the taste_descriptor filter above,
                // because filter application order is not guaranteed.
                AllowedFilter::callback('taste_descriptor_match', function () {
                    //
                }),
                AllowedFilter::callback('main_ingredients', function ($query, $value) use ($ingredientQuery, $barMembership) {
                    if ($value === true) {
                        $ingredients = $ingredientQuery->getMainIngredientsOfCocktails($barMembership->bar_id);
                        $query->whereIn('ingredients.id', $ingredients->pluck('ingredient_id'));
                    }
                }),
                AllowedFilter::callback('complex', function ($query, $value) {
                    if ($value === true) {
                        $query->whereHas('ingredientParts');
                    }
                }),
                AllowedFilter::callback('descendants_of', function ($query, $value) {
                    // descendantsOf adds OR predicates. Keep the entire group
                    // under the current bar and the user's other filters.
                    $query->where(function ($families) use ($value): void {
                        foreach ((array) $value as $id) {
                            $families->descendantsOf((int) $id);
                        }
                    });
                }),
            ])
            ->defaultSort('name')
            ->allowedSorts([
                AllowedSort::custom('relevance', new SortNameRelevance($this->request->input('filter.name'))),
                'name',
                'created_at',
                'strength',
                AllowedSort::callback('potential_bar_shelf_cocktails', function ($query, bool $descending) use ($barMembership, $ingredientQuery) {
                    $barIngredientIds = DB::table('bar_ingredients')
                        ->where('bar_id', $barMembership->bar_id)
                        ->pluck('ingredient_id')
                        ->toArray();
                    $complexIngredientIds = $ingredientQuery->resolveComplexIngredients($barIngredientIds);

                    $ingredientIds = array_merge($barIngredientIds, $complexIngredientIds);

                    $query->orderByPotentialCocktailCount($ingredientIds, $descending);
                }),
                AllowedSort::field('total_cocktails', 'cocktails_count'),
            ])
            ->allowedIncludes([
                'parentIngredient', 'ingredientParts', 'images', 'descendants', 'ancestors', 'tasteDescriptors',
                AllowedInclude::callback('prices', fn ($prices) => $prices->with('priceCategory')),
                AllowedInclude::custom('substitutes', new IncludeSubstitutes()),
            ])
            ->withCount('cocktails')
            ->filterByBar('ingredients')
            ->withInBarShelfColumn()
            ->with('bar.shelfIngredients', 'ratings')
            ->withRatings($this->request->user()->id);
    }

    private function getTasteDescriptorMatchMode(): string
    {
        $mode = mb_strtolower(trim((string) $this->request->input('filter.taste_descriptor_match', 'any')));

        return in_array($mode, ['any', 'all'], true) ? $mode : 'any';
    }
}
