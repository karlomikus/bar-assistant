<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Illuminate\Support\Collection;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Models\Concerns\HasImages;
use Kami\Cocktail\Models\Concerns\HasRating;
use Kami\Cocktail\Models\Concerns\HasAuthors;
use Kami\Cocktail\Models\Concerns\HasBarSlug;
use Kami\Cocktail\Models\Concerns\IsExternalized;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Kami\Cocktail\Models\Concerns\HasBarAwareScope;
use Kami\Cocktail\Models\Relations\HasManyAncestors;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Kami\Cocktail\Models\Relations\HasManyDescendants;
use Kami\Cocktail\Models\ValueObjects\UnitValueObject;
use Kami\Cocktail\Models\ValueObjects\MaterializedPath;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;

#[\Illuminate\Database\Eloquent\Attributes\Fillable([
    'name',
    'strength',
    'description',
    'history',
    'origin',
    'color',
    'parent_ingredient_id',
])]
#[UseEloquentBuilder(IngredientBuilder::class)]
class Ingredient extends BaseModel implements UploadableInterface, IsExternalized
{
    /** @use \Illuminate\Database\Eloquent\Factories\HasFactory<\Database\Factories\IngredientFactory> */
    use HasFactory;
    use Searchable;
    use HasImages;
    use HasBarSlug;
    use HasRating;
    use HasBarAwareScope;
    use HasAuthors;

    protected function casts(): array
    {
        return [
            'zh' => 'array',
            'knowledge_overrides' => 'array',
            'strength' => 'float',
            'sugar_g_per_ml' => 'float',
            'acidity' => 'float',
        ];
    }

    public function getUploadPath(): string
    {
        return 'ingredients/' . $this->bar_id . '/';
    }

    public function getExternalId(): string
    {
        return (Str::slug($this->name) ?: 'ingredient') . '_' . $this->id;
    }

    /**
     * @return BelongsToMany<Cocktail, $this>
     */
    public function cocktails(): BelongsToMany
    {
        return $this->belongsToMany(Cocktail::class, CocktailIngredient::class);
    }

    /**
     * @return BelongsTo<Bar, $this>
     */
    public function bar(): BelongsTo
    {
        return $this->belongsTo(Bar::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Ingredient::class, 'parent_ingredient_id', 'id');
    }

    /**
     * @return HasMany<Ingredient, $this>
     */
    public function allChildren(): HasMany
    {
        return $this->hasMany(Ingredient::class, 'parent_ingredient_id', 'id')->with('allChildren');
    }

    public function descendants(): HasManyDescendants
    {
        return new HasManyDescendants($this, 'materialized_path');
    }

    public function ancestors(): HasManyAncestors
    {
        return new HasManyAncestors($this, 'materialized_path');
    }

    /**
     * @return BelongsTo<Ingredient, $this>
     */
    public function parentIngredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class, 'parent_ingredient_id', 'id');
    }

    /**
     * @return BelongsTo<Calculator, $this>
     */
    public function calculator(): BelongsTo
    {
        return $this->belongsTo(Calculator::class);
    }

    /**
     * @return HasMany<CocktailIngredientSubstitute, $this>
     */
    public function cocktailIngredientSubstitutes(): HasMany
    {
        return $this->hasMany(CocktailIngredientSubstitute::class);
    }

    /** @return HasManyThrough<CocktailIngredientSubstitute, CocktailIngredient, $this> */
    public function substituteOptions(): HasManyThrough
    {
        return $this->hasManyThrough(CocktailIngredientSubstitute::class, CocktailIngredient::class);
    }

    /**
     * @return HasMany<ComplexIngredient, $this>
     */
    public function ingredientParts(): HasMany
    {
        return $this->hasMany(ComplexIngredient::class, 'main_ingredient_id');
    }

    /**
     * @return HasMany<IngredientPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(IngredientPrice::class);
    }

    /**
     * @return HasMany<IngredientReview, $this>
     */
    public function ingredientReviews(): HasMany
    {
        return $this->hasMany(IngredientReview::class);
    }

    /**
     * @return BelongsToMany<TasteDescriptor, $this>
     */
    public function tasteDescriptors(): BelongsToMany
    {
        return $this->belongsToMany(TasteDescriptor::class);
    }

    /**
     * @return array{user: float|null, average: float, total_votes: int}
     */
    public function getRatingSummary(?int $barMembershipId): array
    {
        $ratings = $this->relationLoaded('ratings') ? $this->ratings : $this->ratings()->get();
        $count = $ratings->count();

        $userRating = null;
        if ($barMembershipId !== null) {
            $userRating = $ratings->firstWhere('bar_membership_id', $barMembershipId)?->rating;
        }

        return [
            'user' => $userRating !== null ? (float) $userRating : null,
            'average' => $count > 0 ? round(((float) $ratings->avg('rating')) * 2) / 2 : 0.0,
            'total_votes' => $count,
        ];
    }

    public function barHasInShelf(): bool
    {
        if (isset($this->in_bar_shelf)) {
            return (bool) $this->in_bar_shelf;
        }

        return $this->bar->shelfIngredients->contains('ingredient_id', $this->id);
    }

    public function barHasInShelfAsComplexIngredient(): bool
    {
        $requiredIngredientIds = $this->ingredientParts->pluck('ingredient_id');
        if ($requiredIngredientIds->isEmpty()) {
            return false;
        }

        $currentShelf = $this->bar->shelfIngredients->pluck('ingredient_id');

        return $requiredIngredientIds->every(fn ($id) => $currentShelf->contains($id));
    }

    public function userHasInShoppingList(User $user): bool
    {
        $items = $user->getShoppingListIngredients($this->bar_id);

        return $items->contains('ingredient_id', $this->id);
    }

    /**
     * Return all ingredients that use this ingredient as a substitute
     *
     * @return Collection<int, Ingredient>
     */
    public function getIngredientsUsedAsSubstituteFor(): Collection
    {
        return $this->cocktailIngredientSubstitutes->pluck('cocktailIngredient.ingredient')->unique('id')->sortBy('name');
    }

    /**
     * Return all ingredients that can be substituted with this ingredient
     *
     * @return Collection<int, Ingredient>
     */
    public function getCanBeSubstitutedWithIngredients(): Collection
    {
        return $this->substituteOptions->pluck('ingredient')->unique('id')->sortBy('name')->values();
    }

    /**
     * @return Collection<int, IngredientPrice>
     */
    public function getPricesWithConvertedUnits(?string $toUnits): Collection
    {
        if ($toUnits === null) {
            return $this->prices;
        }

        $newPrices = $this->prices->map(function (IngredientPrice $ip) use ($toUnits) {
            $convertedAmount = $ip->getAmount()->convertTo(new UnitValueObject($toUnits));
            $ip->amount = $convertedAmount->amountMin;
            $ip->units = $convertedAmount->units->value;

            return $ip;
        });

        return $newPrices;
    }

    #[\Override]
    public function delete(): ?bool
    {
        $ids = $this->cocktails()->pluck('cocktails.id');
        $this->deleteImages();
        $this->deleteRatings();
        $deleted = parent::delete();
        resolve(KnowledgeSync::class)->refreshIds($this->bar_id, $ids);

        return $deleted;
    }

    /**
     * @param \Illuminate\Database\Eloquent\Collection<int, Cocktail> $models
     * @return \Illuminate\Database\Eloquent\Collection<int, Cocktail>
     */
    public function makeSearchableUsing(Collection $models): Collection
    {
        return $models->load('images', 'ancestors');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'catalog_id' => $this->catalog_id,
            'zh' => $this->getChineseSummary(),
            'name_zh' => $this->zh['name'] ?? null,
            'strength' => $this->strength,
            'color' => $this->color,
            // Meilisearch ranks each alias as a separate field. A single array pushes
            // exact aliases behind longer product names before the first page is returned.
            // The client still receives the original list in zh.aliases.
            'aliases' => (object) ($this->zh['aliases'] ?? []),
            'search_terms' => $this->search_terms,
            'origin' => $this->origin,
            'flavors' => $this->zh['flavor'] ?? [],
            'slug' => $this->slug,
            'name' => $this->name,
            'image_url' => $this->getMainImageUrl(),
            'description' => $this->description,
            'category' => $this->getMaterializedPathAsString(),
            'bar_id' => $this->bar_id,
            'units' => $this->getDefaultUnits()?->value,
        ];
    }

    /** @return array<string,mixed>|null */
    public function getChineseSummary(): ?array
    {
        $zh = $this->zh;
        return $zh === null ? null : array_intersect_key($zh, array_flip(['name', 'aliases', 'category', 'flavor', 'vessel', 'estimated_color', 'strength_unverified']));
    }

    public function getMaterializedPath(): MaterializedPath
    {
        if ($this->isRoot()) {
            return MaterializedPath::fromString(null);
        }

        return MaterializedPath::fromString($this->materialized_path);
    }

    public function isRoot(): bool
    {
        return $this->parent_ingredient_id === null;
    }

    public function getMaterializedPathAsString(bool $chinese = false): ?string
    {
        if ($this->materialized_path === null) {
            return null;
        }

        return $this->ancestors->map(fn (self $ingredient) => $chinese ? ($ingredient->zh['name'] ?? $ingredient->name) : $ingredient->name)->implode(' > ');
    }

    /**
     * @return Collection<array-key, self>
     */
    public function barShelfVariants(): Collection
    {
        $descendantIds = $this->descendants->pluck('id');
        $shelfIngredientIds = $this->bar->shelfIngredients->pluck('ingredient_id');

        return $this->descendants->whereIn('id', $descendantIds->intersect($shelfIngredientIds))->sortBy('name');
    }

    public function getDefaultUnits(): ?UnitValueObject
    {
        if (!$this->units) {
            return null;
        }

        return new UnitValueObject($this->units);
    }
}
