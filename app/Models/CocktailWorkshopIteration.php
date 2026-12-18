<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $cocktail_workshop_id
 * @property int $version
 * @property int|null $cocktail_method_id
 * @property int|null $glass_id
 * @property float|null $abv
 * @property float|null $volume_ml
 * @property float|null $rating
 * @property string|null $tasting_notes
 * @property array<string, mixed> $ingredients_snapshot
 */
#[Fillable([
    'cocktail_workshop_id',
    'version',
    'cocktail_method_id',
    'glass_id',
    'abv',
    'volume_ml',
    'rating',
    'tasting_notes',
    'ingredients_snapshot',
    'created_at',
    'updated_at',
])]
class CocktailWorkshopIteration extends BaseModel
{
    /**
     * @return array<string, array<string, mixed>>
     */
    protected function casts(): array
    {
        return [
            'abv' => 'float',
            'volume_ml' => 'float',
            'rating' => 'float',
            'ingredients_snapshot' => 'array',
        ];
    }

    /**
     * @return BelongsTo<CocktailWorkshop, $this>
     */
    public function workshop(): BelongsTo
    {
        return $this->belongsTo(CocktailWorkshop::class, 'cocktail_workshop_id');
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
}
