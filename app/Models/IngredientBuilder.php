<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @extends Builder<Ingredient>
 */
class IngredientBuilder extends Builder
{
    /**
     * @return self
     */
    public function withInBarShelfColumn(): self
    {
        $this
            ->leftJoin('bar_ingredients AS bi', function (JoinClause $join) {
                $join->on('ingredients.id', '=', 'bi.ingredient_id')
                    ->on('ingredients.bar_id', '=', 'bi.bar_id');
            })
            ->addSelect(DB::raw('CASE WHEN bi.id IS NOT NULL THEN true ELSE false END AS in_bar_shelf'))
            ->groupBy('ingredients.id');

        return $this;
    }

    /**
     * @return self
     */
    public function onShoppingList(int $barMembershipId): self
    {
        $this->join('user_shopping_lists', 'user_shopping_lists.ingredient_id', '=', 'ingredients.id')
            ->where('user_shopping_lists.bar_membership_id', $barMembershipId);

        return $this;
    }

    /**
     * @return self
     */
    public function inUserShelf(int $barMembershipId): self
    {
        $this->join('user_ingredients', 'user_ingredients.ingredient_id', '=', 'ingredients.id')
            ->where('user_ingredients.bar_membership_id', $barMembershipId);

        return $this;
    }

    /**
     * @return self
     */
    public function onlyRootIngredients(int $barId): self
    {
        $this->whereNull('parent_ingredient_id')->whereExists(function (QueryBuilder $query) use ($barId) {
            $query->select('1')
                ->from('ingredients as children')
                ->where('children.bar_id', $barId)
                ->whereColumn('children.parent_ingredient_id', 'ingredients.id');
        });

        return $this;
    }

    /**
     * @return self
     */
    public function descendantsOf(int $ingredientId): self
    {
        $this->orWhere('ingredients.materialized_path', 'LIKE', function (QueryBuilder $query) use ($ingredientId) {
            $query->selectRaw("COALESCE(materialized_path, '') || id || '/%'")
                ->from('ingredients')
                ->where('id', $ingredientId);
        });

        return $this;
    }

    /**
     * @return self
     */
    public function withRatings(int $userId): self
    {
        $this->addSelect([
            'average_rating' => Rating::selectRaw('AVG(rating)')
                ->whereColumn('rateable_id', 'ingredients.id')
                ->whereColumn('rateable_type', Ingredient::class),
            'user_rating' => Rating::select('rating')
                ->whereColumn('rateable_id', 'ingredients.id')
                ->whereColumn('rateable_type', Ingredient::class)
                ->where('bar_memberships.user_id', $userId)
                ->join('bar_memberships', 'bar_memberships.id', '=', 'ratings.bar_membership_id'),
        ]);

        return $this;
    }

    /**
     * @param array<int> $availableIngredientIds Ingredient IDs available in the bar shelf, including complex ingredient resolution
     * @return self
     */
    public function orderByPotentialCocktailCount(array $availableIngredientIds, bool $descending): self
    {
        $direction = $descending ? 'desc' : 'asc';

        $this->selectRaw('ingredients.*, COUNT(DISTINCT ci.cocktail_id) AS potential_cocktails_count')
            ->leftJoin('cocktail_ingredients AS ci', function (JoinClause $join) use ($availableIngredientIds) {
                $join->on('ci.ingredient_id', '=', 'ingredients.id')
                    ->whereNotIn('ci.ingredient_id', $availableIngredientIds);
            })
            ->groupBy('ingredients.id')
            ->orderBy('potential_cocktails_count', $direction);

        return $this;
    }

    /**
     * All ingredients that can be substituted with the given ingredient
     *
     * @param int $ingredientId
     * @return self
     */
    public function substitutableFor(int $ingredientId): self
    {
        $this->select('ingredients.*')
            ->distinct()
            ->from('cocktail_ingredient_substitutes')
            ->join('cocktail_ingredients', 'cocktail_ingredients.id', 'cocktail_ingredient_substitutes.cocktail_ingredient_id')
            ->join('ingredients', 'ingredients.id', 'cocktail_ingredient_substitutes.ingredient_id')
            ->where('cocktail_ingredients.ingredient_id', $ingredientId);

        return $this;
    }
}
