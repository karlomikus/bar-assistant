<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * @property int $id
 * @property int $bar_id
 * @property int $bar_membership_id
 * @property string $name
 * @property string|null $notes
 * @property int|null $cocktail_method_id
 * @property int|null $glass_id
 * @property int|null $parent_cocktail_id
 * @property int|null $promoted_cocktail_id
 * @property string|null $template_key
 */
#[Fillable([
    'bar_id',
    'bar_membership_id',
    'name',
    'notes',
    'cocktail_method_id',
    'glass_id',
    'parent_cocktail_id',
    'promoted_cocktail_id',
    'template_key',
])]
class CocktailWorkshop extends BaseModel
{
    /** @use \Illuminate\Database\Eloquent\Factories\HasFactory<\Database\Factories\CocktailWorkshopFactory> */
    use HasFactory;

    /**
     * @return HasMany<CocktailWorkshopIngredient, $this>
     */
    public function ingredients(): HasMany
    {
        return $this->hasMany(CocktailWorkshopIngredient::class)->orderBy('sort');
    }

    /**
     * @return HasMany<CocktailWorkshopIteration, $this>
     */
    public function iterations(): HasMany
    {
        return $this->hasMany(CocktailWorkshopIteration::class)->orderBy('version');
    }

    /**
     * @return BelongsTo<Bar, $this>
     */
    public function bar(): BelongsTo
    {
        return $this->belongsTo(Bar::class);
    }

    /**
     * @return BelongsTo<BarMembership, $this>
     */
    public function barMembership(): BelongsTo
    {
        return $this->belongsTo(BarMembership::class);
    }

    /**
     * @return BelongsTo<CocktailMethod, $this>
     */
    public function method(): BelongsTo
    {
        return $this->belongsTo(CocktailMethod::class, 'cocktail_method_id');
    }

    /**
     * @return BelongsTo<Glass, $this>
     */
    public function glass(): BelongsTo
    {
        return $this->belongsTo(Glass::class);
    }

    /**
     * @return BelongsTo<Cocktail, $this>
     */
    public function parentCocktail(): BelongsTo
    {
        return $this->belongsTo(Cocktail::class, 'parent_cocktail_id');
    }

    /**
     * @return BelongsTo<Cocktail, $this>
     */
    public function promotedCocktail(): BelongsTo
    {
        return $this->belongsTo(Cocktail::class, 'promoted_cocktail_id');
    }
}
