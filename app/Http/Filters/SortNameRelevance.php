<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Filters;

use Spatie\QueryBuilder\Sorts\Sort;
use Illuminate\Database\Eloquent\Builder;

/**
 * Rank a recipe or ingredient name ahead of mentions in glass, flavor and tool metadata.
 * The sort must run before pagination so exact matches still appear on a small screen.
 */
final readonly class SortNameRelevance implements Sort
{
    public function __construct(private mixed $term)
    {
    }

    public function __invoke(Builder $query, bool $descending, string $property): void
    {
        $needle = is_string($this->term) ? mb_strtolower(trim($this->term)) : '';
        $name = $query->qualifyColumn('name');
        if ($needle !== '') {
            $grammar = $query->getQuery()->getGrammar();
            $original = $grammar->wrap($name);
            $chinese = $grammar->wrap($query->qualifyColumn('zh->name'));
            $aliases = $grammar->wrap($query->qualifyColumn('zh->aliases'));
            $postgres = $query->getConnection()->getDriverName() === 'pgsql';
            $list = $postgres ? "jsonb_array_elements_text(($aliases)::jsonb)" : "json_each($aliases)";
            $position = $postgres ? 'STRPOS' : 'INSTR';
            $direction = $descending ? 'DESC' : 'ASC';
            $query->orderByRaw(
                "CASE WHEN LOWER($original) = ? OR LOWER($chinese) = ? THEN 0
                    WHEN EXISTS (SELECT 1 FROM $list WHERE LOWER(value) = ?) THEN 1
                    WHEN $position(LOWER($original), ?) > 0 OR $position(LOWER($chinese), ?) > 0 THEN 2
                    ELSE 3 END $direction",
                array_fill(0, 5, $needle),
            );
        }
        $query->orderBy($name)->orderBy($query->qualifyColumn('id'));
    }
}
