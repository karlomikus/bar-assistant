<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Carbon\Carbon;
use Brick\Money\Money;
use Kami\Cocktail\Utils;
use Illuminate\Support\Str;
use Brick\Math\RoundingMode;
use Laravel\Scout\Searchable;
use Spatie\Sluggable\HasSlug;
use Symfony\Component\Uid\Ulid;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Support\Collection;
use Brick\Money\Context\DefaultContext;
use Illuminate\Database\Eloquent\Builder;
use Kami\Cocktail\Models\Concerns\HasNotes;
use Kami\Cocktail\Models\Concerns\HasImages;
use Kami\Cocktail\Models\Concerns\HasRating;
use Kami\Cocktail\Models\Concerns\HasAuthors;
use BarAssistant\Domain\Ingredient\IngredientId;
use Kami\Cocktail\Models\Concerns\IsExternalized;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Kami\Cocktail\Models\Concerns\HasBarAwareScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Kami\Cocktail\Models\Collection as CocktailCollection;
use BarAssistant\Domain\Ingredient\ComplexIngredientResolver;

class Cocktail extends BaseModel implements UploadableInterface, IsExternalized
{
    /** @use \Illuminate\Database\Eloquent\Factories\HasFactory<\Database\Factories\CocktailFactory> */
    use HasFactory;
    use Searchable;
    use HasImages;
    use HasSlug;
    use HasRating;
    use HasNotes;
    use HasBarAwareScope;
    use HasAuthors;

    public function getUploadPath(): string
    {
        return 'cocktails/' . $this->bar_id . '/';
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom(['name', 'bar_id'])
            ->saveSlugsTo('slug');
    }

    public function getExternalId(): string
    {
        return Str::slug($this->name) . '_' . $this->id;
    }

    /**
     * @return BelongsTo<Glass, $this>
     */
    public function glass(): BelongsTo
    {
        return $this->belongsTo(Glass::class);
    }

    /**
     * @return BelongsTo<Bar, $this>
     */
    public function bar(): BelongsTo
    {
        return $this->belongsTo(Bar::class);
    }

    /**
     * @return HasMany<CocktailIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(CocktailIngredient::class)->orderBy('sort');
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return BelongsToMany<Utensil, $this>
     */
    public function utensils(): BelongsToMany
    {
        return $this->belongsToMany(Utensil::class);
    }

    /**
     * @return BelongsTo<CocktailMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(CocktailMethod::class, 'cocktail_method_id');
    }

    /**
     * @return BelongsToMany<CocktailCollection, $this>
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(CocktailCollection::class, 'collections_cocktails');
    }

    /**
     * @return HasMany<MenuCocktail, $this>
     */
    public function menuCocktails(): HasMany
    {
        return $this->hasMany(MenuCocktail::class);
    }

    /**
     * @return HasMany<Cocktail, $this>
     */
    public function cocktailVarieties(): HasMany
    {
        return $this->hasMany(Cocktail::class, 'parent_cocktail_id');
    }

    /**
     * @return BelongsTo<Cocktail, $this>
     */
    public function parentCocktail(): BelongsTo
    {
        return $this->belongsTo(Cocktail::class, 'parent_cocktail_id');
    }

    public function deleteFromMenu(): void
    {
        $this->menuCocktails()->delete();
    }

    #[\Override]
    public function delete(): ?bool
    {
        $this->deleteImages();
        $this->deleteRatings();
        $this->deleteNotes();
        $this->deleteFromMenu(); // Fix for missing FK constraints in older versions

        return parent::delete();
    }

    /**
     * Calculate cocktail ABV
     *
     * @return null|float
     */
    public function getABV(): ?float
    {
        if ($this->cocktail_method_id === null) {
            return null;
        }

        $this->loadMissing('ingredients.ingredient');

        $ingredientsForABV = [];
        foreach ($this->ingredients as $cocktailIngredient) {
            $volumeInMl = Utils::getVolumeInMl($cocktailIngredient->getAmount());
            if ($volumeInMl === null) {
                continue;
            }

            $ingredientsForABV[] = [
                'amount' => $volumeInMl,
                'strength' => $cocktailIngredient->ingredient->strength ?? 0,
            ];
        }

        return Utils::calculateAbv($ingredientsForABV, $this->method->dilution_percentage);
    }

    public function getVolume(): float
    {
        $ingredients = $this->ingredients->map(fn ($i) => $i->getAmount())->toArray();

        /** @var CocktailMethod|null $method */
        $method = $this->method;
        $dilutionPercentage = $method !== null ? (float) $method->dilution_percentage : 0.0;

        return Utils::calculateVolume($ingredients, dilutionPercentage: $dilutionPercentage);
    }

    public function getAlcoholUnits(): float
    {
        if ($this->cocktail_method_id === null) {
            return 0.0;
        }

        $settings = $this->bar?->settings ?? [];
        $region = is_array($settings) ? ($settings['standard_drink_region'] ?? 'uk') : 'uk';
        $threshold = $region === 'us' ? 14 : 8;

        $pureAlcoholGrams = $this->getVolume() * ($this->getABV() / 100) * 0.789;

        return (float) number_format($pureAlcoholGrams / $threshold, 2);
    }

    public function getCalories(): int
    {
        if ($this->getABV() === null) {
            return 0;
        }

        // It's important to note that the calorie content of mixed drinks can vary significantly
        // depending on the type and amount of mixers used. Drinks with sugary mixers or syrups
        // will generally have higher calorie counts.
        $averageAlcCalories = 7;

        return (int) floor($this->getVolume() * ($this->getABV() / 100) * $averageAlcCalories);
    }

    public function getMainIngredient(): ?CocktailIngredient
    {
        return $this->ingredients->first();
    }

    public function makePublic(Carbon $dateTime): self
    {
        $publicUlid = new Ulid();

        $this->public_id = (string) $publicUlid;
        $this->public_at = $dateTime;
        $this->public_expires_at = null;
        $this->save();

        return $this;
    }

    public function makePrivate(): self
    {
        $this->public_id = null;
        $this->public_at = null;
        $this->public_expires_at = null;
        $this->save();

        return $this;
    }

    public function addToCollection(CocktailCollection $collection): void
    {
        $collection->cocktails()->attach($this);
    }

    /**
     * Only user favorites
     *
     * @param Builder<Cocktail> $baseQuery
     * @param array<int> $barMembershipIds
     * @return Builder<Cocktail>
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function userFavorites(Builder $baseQuery, array $barMembershipIds): Builder
    {
        return $baseQuery->whereIn('cocktails.id', function (\Illuminate\Database\Query\Builder $query) use ($barMembershipIds) {
            $query->select('cocktail_id')
                ->from('cocktail_favorites')
                ->whereIn('bar_membership_id', $barMembershipIds);
        });
    }

    /**
     * Include ratings information
     *
     * @param Builder<Cocktail> $query
     * @param int $userId
     * @return Builder<Cocktail>
     */
    #[\Illuminate\Database\Eloquent\Attributes\Scope]
    protected function withRatings(Builder $query, int $userId): Builder
    {
        $this->loadMissing('ratings');

        return $query->addSelect([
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
     * @return Collection<int, string>
     */
    public function getIngredientNames(): Collection
    {
        return $this->ingredients->pluck('ingredient.name');
    }

    /**
     * @param \Illuminate\Database\Eloquent\Collection<int, Cocktail> $models
     * @return \Illuminate\Database\Eloquent\Collection<int, Cocktail>
     */
    public function makeSearchableUsing(Collection $models): Collection
    {
        return $models->load('ingredients.ingredient', 'tags', 'images');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image_url' => $this->getMainImageThumbUrl(),
            'short_ingredients' => $this->getIngredientNames()->toArray(),
            'tags' => $this->tags->pluck('name')->toArray(),
            'bar_id' => $this->bar_id,
        ];
    }

    public function getNextCocktail(): ?Cocktail
    {
        return $this->distinct()->where('bar_id', $this->bar_id)->orderBy('name')->limit(1)->where('name', '>', $this->name)->first();
    }

    public function getPrevCocktail(): ?Cocktail
    {
        return $this->distinct()->where('bar_id', $this->bar_id)->orderBy('name', 'desc')->limit(1)->where('name', '<', $this->name)->first();
    }

    public function getBarShelfMatchPercentage(): float
    {
        $currentShelf = $this->bar->shelfIngredients;
        $totalIngredients = $this->ingredients->count();
        $matchIngredients = $this->ingredients->filter(fn (CocktailIngredient $ci) => $currentShelf->contains('ingredient_id', $ci->ingredient_id))->count();

        return ($matchIngredients / $totalIngredients) * 100;
    }

    /**
     * TODO: Used primarly by menu item check, could probably be refactored in future
     */
    public function inBarShelf(): bool
    {
        $shelfIngredientIds = array_map(intval(...), $this->bar->shelfIngredients->pluck('ingredient_id')->unique()->values()->all());

        if (count($shelfIngredientIds) === 0) {
            return $this->ingredients->every(fn (CocktailIngredient $cocktailIngredient): bool => $cocktailIngredient->optional);
        }

        // Same matching rules as the shelf cocktails query: complex
        // ingredients that can be fully composed from the shelf count
        // as being on the shelf
        $makeableComplexIngredientIds = array_map(
            static fn (IngredientId $ingredientId): int => $ingredientId->value,
            resolve(ComplexIngredientResolver::class)->findMakeableMainIngredientIds(
                array_map(static fn (int $ingredientId): IngredientId => new IngredientId($ingredientId), $shelfIngredientIds)
            )
        );

        $shelfIngredientMap = array_fill_keys([...$shelfIngredientIds, ...$makeableComplexIngredientIds], true);

        /** @var Collection<int, CocktailIngredient> $unmatchedIngredients */
        $unmatchedIngredients = new Collection();

        foreach ($this->ingredients as $cocktailIngredient) {
            if ($cocktailIngredient->optional) {
                continue;
            }

            if (isset($shelfIngredientMap[$cocktailIngredient->ingredient_id])) {
                continue;
            }

            $unmatchedIngredients->push($cocktailIngredient);
        }

        if (count($unmatchedIngredients) === 0) {
            return true;
        }

        $this->loadMissing(['ingredients.substitutes', 'ingredients.ingredient']);

        // Substitutes are matched exactly, same as the shelf cocktails query
        $unmatchedIngredients = $unmatchedIngredients->reject(
            fn (CocktailIngredient $cocktailIngredient): bool => $cocktailIngredient->substitutes->contains(
                static fn (CocktailIngredientSubstitute $substitute): bool => isset($shelfIngredientMap[$substitute->ingredient_id])
            )
        );

        if (count($unmatchedIngredients) === 0) {
            return true;
        }

        // When an ingredient is not specified, any of its descendants on the shelf matches
        $variantPrefixes = [];
        foreach ($unmatchedIngredients as $cocktailIngredient) {
            if (!$cocktailIngredient->is_specified) {
                $variantPrefixes[$cocktailIngredient->ingredient_id] = ($cocktailIngredient->ingredient->materialized_path ?? '') . $cocktailIngredient->ingredient_id . '/';
            }
        }

        if (count($variantPrefixes) > 0) {
            $variantIngredientIds = $this->findShelfVariantIngredientIds($variantPrefixes, array_keys($shelfIngredientMap));

            $unmatchedIngredients = $unmatchedIngredients->reject(
                static fn (CocktailIngredient $cocktailIngredient): bool => !$cocktailIngredient->is_specified && isset($variantIngredientIds[$cocktailIngredient->ingredient_id])
            );
        }

        return count($unmatchedIngredients) === 0;
    }

    /**
     * Find which of the given parent ingredient IDs have at least one
     * descendant ingredient in the given list of shelf ingredient IDs.
     *
     * @param array<int, string> $variantPrefixes Parent ingredient ID => materialized path prefix
     * @param array<int, int> $shelfIngredientIds
     * @return array<int, bool>
     */
    private function findShelfVariantIngredientIds(array $variantPrefixes, array $shelfIngredientIds): array
    {
        $matchedIngredientIds = [];

        Ingredient::query()
            ->whereIn('id', $shelfIngredientIds)
            ->get(['id', 'parent_ingredient_id', 'materialized_path'])
            ->each(function (Ingredient $shelfIngredient) use ($variantPrefixes, &$matchedIngredientIds): void {
                if ($shelfIngredient->parent_ingredient_id !== null && isset($variantPrefixes[$shelfIngredient->parent_ingredient_id])) {
                    $matchedIngredientIds[$shelfIngredient->parent_ingredient_id] = true;

                    return;
                }

                foreach ($variantPrefixes as $ingredientId => $prefix) {
                    if ($shelfIngredient->materialized_path !== null && str_starts_with($shelfIngredient->materialized_path, $prefix)) {
                        $matchedIngredientIds[$ingredientId] = true;

                        return;
                    }
                }
            });

        return $matchedIngredientIds;
    }

    /**
     * @return array<string, mixed>
     */
    public function asJsonLDSchema(): array
    {
        return [
            "@context" => "https://schema.org",
            "@type" => "Recipe",
            "author" => [
                '@type' => 'Organization',
                'name' => "Recipe exported from Bar Assistant"
            ],
            "name" => $this->name,
            "datePublished" => $this->created_at->format('Y-m-d'),
            "description" => $this->description,
            "image" => [
                "@type" => "ImageObject",
                "author" => $this->getMainImage()?->copyright,
                "url" => $this->getMainImage()?->getImageUrl(),
            ],
            'recipeInstructions' => $this->instructions,
            "cookingMethod" => $this->method?->name,
            "recipeYield" => "1 drink",
            "recipeCategory" => "Drink",
            "recipeCuisine" => "Cocktail",
            "keywords" => $this->tags->pluck('name')->implode(', '),
            "recipeIngredient" => $this->ingredients->map(fn (CocktailIngredient $ci) => $ci->amount . ' ' . $ci->units . ' ' . $ci->ingredient->name),
        ];
    }

    public function calculatePrice(PriceCategory $priceCategory): Money
    {
        $totalPrice = Money::of(0, $priceCategory->getCurrency())->toRational();

        /** @var CocktailIngredient */
        foreach ($this->ingredients as $cocktailIngredient) {
            $pricePerPour = $cocktailIngredient->getConvertedPricePerUse($priceCategory);

            if ($pricePerPour === null) {
                continue;
            }

            $totalPrice = $totalPrice->plus($pricePerPour);
        }

        return $totalPrice->toContext(new DefaultContext(), RoundingMode::Down);
    }

    public function loadDefaultRelations(): self
    {
        $this->load([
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

        return $this;
    }
    protected function casts(): array
    {
        return [
            'public_at' => 'datetime',
            'public_expires_at' => 'datetime',
        ];
    }
}
