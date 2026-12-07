<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class CocktailBuilder extends Builder
{
    /**
     * @return self
     */
    public function withDefaultRelations(): self
    {
        return $this->with([
            'ingredients.ingredient.ingredientParts',
            'images',
            'tags',
            'glass',
            'ingredients.substitutes',
            'method',
            'createdUser',
            'updatedUser',
            'collections',
            'utensils',
            'ratings',
            'ingredients.ingredient.bar.shelfIngredients',
            'ingredients.ingredient.descendants',
            'parentCocktail.images',
            'cocktailVarieties.images',
        ]);
    }

    public function withTotalIngredients(): self
    {
        return $this->addSelect([
            'total_ingredients' => function (QueryBuilder $query) {
                $query->selectRaw('COUNT(*)')
                    ->from('cocktail_ingredients')
                    ->whereColumn('cocktail_ingredients.cocktail_id', 'cocktails.id');
            },
        ]);
    }

    public function withMissingBarIngredients(): self
    {
        return $this->addSelect([
            'missing_bar_ingredients' => function (QueryBuilder $query) {
                $query->selectRaw('(SELECT COUNT(*) FROM cocktail_ingredients WHERE cocktail_ingredients.cocktail_id = cocktails.id) - COUNT(bi.ingredient_id)');
            },
        ]);
    }

    public function withReviewsCount(): self
    {
        return $this->addSelect([
            'reviews_count' => function (QueryBuilder $query) {
                $query->selectRaw('(SELECT COUNT(*) FROM cocktail_reviews WHERE cocktail_reviews.cocktail_id = cocktails.id)');
            },
        ]);
    }

    public function withRatings(int $userId): self
    {
        return $this->addSelect([
            'average_rating' => Rating::selectRaw('AVG(rating)')
                ->whereColumn('rateable_id', 'cocktails.id')
                ->whereColumn('rateable_type', Cocktail::class),
            'user_rating' => Rating::select('rating')
                ->whereColumn('rateable_id', 'cocktails.id')
                ->whereColumn('rateable_type', Cocktail::class)
                ->where('bar_memberships.user_id', $userId)
                ->join('bar_memberships', 'bar_memberships.id', '=', 'ratings.bar_membership_id'),
        ]);
    }

    /**
    * @param array<int> $collectionIds
    */
    public function whereInMemberCollections(int $barMembershipId, array $collectionIds): self
    {
        return $this->whereHas('collections', function (Builder $query) use ($collectionIds, $barMembershipId) {
            $query->whereIn('collections.id', $collectionIds)
                ->join('bar_memberships', 'bar_memberships.id', '=', 'collections.bar_membership_id')
                ->where(function (Builder $query) use ($barMembershipId) {
                    $query->where('collections.bar_membership_id', $barMembershipId)->orWhere('is_bar_shared', true);
                });
        });
    }

    /**
     * @param array<int> $barMembershipIds
     */
    public function favoritedBy(array $barMembershipIds): self
    {
        return $this->whereIn('cocktails.id', function (QueryBuilder $query) use ($barMembershipIds) {
            $query->select('cocktail_id')
                ->from('cocktail_favorites')
                ->whereIn('bar_membership_id', $barMembershipIds);
        });
    }

    public function withIsFavoritedByMember(int $barMembershipId): self
    {
        return $this->addSelect([
            'is_favorited_by_member' => DB::table('cocktail_favorites')
                ->selectRaw('1')
                ->whereColumn('cocktail_favorites.cocktail_id', 'cocktails.id')
                ->where('cocktail_favorites.bar_membership_id', $barMembershipId)
                ->limit(1),
        ]);
    }
}
