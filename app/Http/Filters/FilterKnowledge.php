<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Filters;

use Kami\Cocktail\Models\Utensil;
use Spatie\QueryBuilder\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * The same facet accepts alternatives (OR). Distinct facets stay ANDed.
 *
 * @implements Filter<\Kami\Cocktail\Models\Cocktail>
 */
final readonly class FilterKnowledge implements Filter
{
    public function __construct(private string $field)
    {
    }

    public function __invoke(Builder $query, mixed $value, string $property): void
    {
        $values = (array) $value;
        if ($property === 'utensil_id') {
            $values = Utensil::query()->where('bar_id', bar()->id)->whereIn('id', $values)->pluck('name')->all();
        }

        if (!$values) {
            $query->whereRaw('0 = 1');

            return;
        }

        $query->where(function (Builder $group) use ($values): void {
            foreach ($values as $term) {
                $group->orWhereJsonContains('cocktails.preparation->' . $this->field, $term);
            }
        });
    }
}
