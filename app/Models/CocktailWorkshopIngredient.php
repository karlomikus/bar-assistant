<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Kami\Cocktail\Models\ValueObjects\UnitValueObject;
use Kami\Cocktail\Models\ValueObjects\AmountValueObject;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;

/**
 * @property int $id
 * @property int $cocktail_workshop_id
 * @property int|null $ingredient_id
 * @property float $amount
 * @property string $units
 * @property int $sort
 * @property bool $optional
 * @property string|null $note
 */
#[WithoutTimestamps]
#[Fillable([
    'cocktail_workshop_id',
    'ingredient_id',
    'amount',
    'units',
    'sort',
    'optional',
    'note',
])]
class CocktailWorkshopIngredient extends BaseModel
{
    /**
     * @return array{amount: 'float', sort: 'integer', optional: 'boolean'}
     */
    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'sort' => 'integer',
            'optional' => 'boolean',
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
     * @return BelongsTo<Ingredient, $this>
     */
    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Ingredient::class);
    }

    public function getAmount(): AmountValueObject
    {
        return new AmountValueObject($this->amount, new UnitValueObject($this->units));
    }
}
