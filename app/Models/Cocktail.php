<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Illuminate\Support\Collection;
use Kami\Cocktail\Models\Concerns\HasNotes;
use Kami\Cocktail\Models\Concerns\HasImages;
use Kami\Cocktail\Models\Concerns\HasRating;
use Kami\Cocktail\Models\Concerns\HasAuthors;
use Kami\Cocktail\Models\Concerns\HasBarSlug;
use Kami\Cocktail\Models\Concerns\IsExternalized;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Kami\Cocktail\Models\Concerns\HasBarAwareScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Kami\Cocktail\Models\Collection as CocktailCollection;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;

#[UseEloquentBuilder(CocktailBuilder::class)]
class Cocktail extends BaseModel implements UploadableInterface, IsExternalized
{
    /** @use \Illuminate\Database\Eloquent\Factories\HasFactory<\Database\Factories\CocktailFactory> */
    use HasFactory;
    use Searchable;
    use HasImages;
    use HasBarSlug;
    use HasRating;
    use HasNotes;
    use HasBarAwareScope;
    use HasAuthors;

    protected function casts(): array
    {
        return [
            'zh' => 'array',
            'knowledge_overrides' => 'array',
            'preparation' => 'array',
            'public_at' => 'datetime',
            'public_expires_at' => 'datetime',
            'volume_ml' => 'float',
            'calories' => 'integer',
        ];
    }

    public function getUploadPath(): string
    {
        return 'cocktails/' . $this->bar_id . '/';
    }

    public function getExternalId(): string
    {
        return (Str::slug($this->name) ?: 'cocktail') . '_' . $this->id;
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
     * @return Collection<int, string>
     */
    public function getIngredientNames(): Collection
    {
        return $this->ingredients->pluck('ingredient.name');
    }

    /** @return list<string> */
    public function getChineseIngredientNames(): array
    {
        return $this->ingredients->map(static fn ($line) => $line->ingredient->zh['name'] ?? $line->ingredient->name)->values()->all();
    }

    /** @return array<string,mixed>|null */
    public function getChineseSummary(): ?array
    {
        $zh = $this->zh;
        return $zh === null ? null : array_intersect_key($zh, array_flip(['name', 'aliases', 'flavor']));
    }

    /**
     * @param \Illuminate\Database\Eloquent\Collection<int, Cocktail> $models
     * @return \Illuminate\Database\Eloquent\Collection<int, Cocktail>
     */
    public function makeSearchableUsing(Collection $models): Collection
    {
        return $models->load('ingredients.ingredient', 'tags', 'images', 'glass');
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        $preparation = $this->preparation;

        return [
            'id' => $this->id,
            'catalog_id' => $this->catalog_id,
            'zh' => $this->getChineseSummary(),
            'name_zh' => $this->zh['name'] ?? null,
            // Meilisearch ranks each alias as a separate field. A single array pushes
            // exact aliases behind longer product names before the first page is returned.
            // The client still receives the original list in zh.aliases.
            'aliases' => (object) ($this->zh['aliases'] ?? []),
            'search_terms' => $this->search_terms,
            'short_ingredients_zh' => $this->getChineseIngredientNames(),
            'glass' => $this->glass?->name,
            'difficulty' => $this->difficulty,
            'abv' => $this->abv,
            'techniques' => $preparation['techniques'] ?? [],
            'flavors' => $preparation['flavors'] ?? [],
            'tools' => $preparation['tools'] ?? [],
            'bases' => $preparation['bases'] ?? [],
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image_url' => $this->getMainImageThumbUrl(),
            'short_ingredients' => $this->getIngredientNames()->toArray(),
            'tags' => $this->tags->pluck('name')->toArray(),
            'bar_id' => $this->bar_id,
        ];
    }
}
