<?php

declare(strict_types=1);

namespace Kami\Cocktail\Http\Filters;

use Illuminate\Support\Str;
use Wamania\Snowball\StemmerFactory;
use Spatie\QueryBuilder\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModelClass of \Illuminate\Database\Eloquent\Model
 * @template-implements \Spatie\QueryBuilder\Filters\Filter<TModelClass>
 */
class FilterNameSearch implements Filter
{
    public function __invoke(Builder $query, mixed $value, string $property)
    {
        if (!is_array($value)) {
            $value = [$value];
        }

        // Cleanup and prepare search terms
        $value = array_map(function ($searchTerm) {
            $searchTerm = mb_strtolower((string) $searchTerm, 'UTF-8');
            $searchTerm = str_replace(
                ['\\', '_', '%'],
                ['\\\\', '\\_', '\\%'],
                $searchTerm,
            );

            return trim($searchTerm);
        }, $value);

        // Filter out empty values
        $value = array_filter($value, fn ($val) => strlen((string) $val) > 0);

        if (count($value) === 0) {
            return $query;
        }

        $stemmer = StemmerFactory::create('en');

        // OR logic between different search term groups
        $query->where(function ($query) use ($value, $stemmer) {
            foreach ($value as $searchTerm) {
                // Split the search term into individual words
                $words = preg_split('/\s+/', $searchTerm, -1, PREG_SPLIT_NO_EMPTY);

                if (empty($words)) {
                    continue;
                }

                // AND logic for all words within a single search term
                $query->orWhere(function ($subQuery) use ($words, $stemmer) {
                    foreach ($words as $word) {
                        $stemmedWord = preg_match('/^[a-z]+$/', $word) ? $stemmer->stem($word) : $word;

                        // Each word must match (AND logic)
                        $subQuery->where(function ($wordQuery) use ($word, $stemmedWord) {
                            $wordQuery->whereRaw("search_terms LIKE ? ESCAPE '\\'", ['%' . $word . '%']);
                            foreach (array_unique([$word, $stemmedWord]) as $token) {
                                $wordQuery->orWhereRaw("LOWER(name) LIKE ? ESCAPE '\\'", ['%' . $token . '%']);
                                // Never turn a non-Latin query into the universal LIKE '%%'.
                                $slug = Str::slug($token);
                                if ($slug !== '' && !preg_match('/\p{Han}/u', $token)) {
                                    $wordQuery->orWhere('slug', 'like', '%' . $slug . '%');
                                }
                            }
                        });
                    }
                });
            }
        });

        return $query;
    }
}
