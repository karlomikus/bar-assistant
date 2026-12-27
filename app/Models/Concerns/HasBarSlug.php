<?php

declare(strict_types=1);

namespace Kami\Cocktail\Models\Concerns;

use Illuminate\Support\Str;
use Kami\Cocktail\Models\Bar;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Illuminate\Database\Eloquent\Builder;

trait HasBarSlug
{
    use HasSlug;

    public static function normalizeSlug(string $name): string
    {
        // Laravel's default transliteration discards Han characters entirely.
        return Str::slug($name, '-', preg_match('/\p{Han}/u', $name) ? '' : 'en');
    }

    public function getSlugOptions(): SlugOptions
    {
        $options = SlugOptions::create()
            ->usingLanguage('')
            ->generateSlugsFrom(function (): string {
                $name = static::normalizeSlug($this->name);
                if ($this instanceof Bar) {
                    $name = rtrim(mb_substr($name, 0, 100), '-');

                    return $name === '' ? 'bar' : (ctype_digit($name) ? 'bar-' . mb_substr($name, 0, 96) : $name);
                }

                $name = $name === '' ? Str::singular($this->getTable()) : $name;

                return rtrim(mb_substr($name, 0, 220), '-') . '-' . $this->bar_id;
            })
            ->saveSlugsTo('slug');

        if ($this instanceof Bar || $this->catalog_id !== null || !$this->isDirty('name')) {
            $options->doNotGenerateSlugsOnUpdate();
        }

        return $options;
    }

    /** @param Builder<static> $query */
    public function scopeByIdOrSlug(Builder $query, string $key): void
    {
        $query->where(ctype_digit($key) ? 'id' : 'slug', $key);
    }

    public function repairNumericSlug(): void
    {
        // Before Chinese names were preserved, the bar ID could be the entire
        // slug. Numeric catalog slugs such as "212-1" are valid and stay put.
        $slug = (string) $this->slug;
        if (preg_match('/^-?\d*$/D', $slug)
            || (!$this instanceof Bar && $this->catalog_id === null && preg_match('/^\d+(?:-\d+)+$/D', $slug) && preg_match('/\p{Han}/u', $this->name))) {
            $this->generateSlug();
        }
    }
}
