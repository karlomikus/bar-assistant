<?php

declare(strict_types=1);

namespace Kami\Cocktail\Knowledge;

use Illuminate\Support\Str;
use Kami\Cocktail\Models\Bar;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Kami\Cocktail\Models\CocktailIngredient;
use Kami\Cocktail\Services\CocktailCalculationService;

final readonly class KnowledgeSync
{
    private const array RELATIONS = ['ingredients.ingredient.ancestors', 'method', 'glass', 'tags', 'utensils'];

    public function __construct(
        private Catalog $catalog,
        private CocktailCalculationService $calculator,
    ) {
    }

    /** Opt in at starter-pack creation or explicitly on a bar that already exists. */
    public function seedGear(int $barId): void
    {
        $gear = $this->catalog->read('gear');
        foreach (['glasses', 'utensils'] as $table) {
            $existing = DB::table($table)->where('bar_id', $barId)->pluck('name')
                ->mapWithKeys(static fn (string $name): array => [mb_strtolower(trim($name)) => true]);
            $rows = [];
            foreach ($gear[$table] as $name => $entry) {
                if ($existing->has(mb_strtolower($name))) {
                    continue;
                }
                $row = ['bar_id' => $barId, 'name' => $name, 'description' => $entry['description'], 'created_at' => now()];
                if ($table === 'glasses') {
                    $row += ['volume' => $entry['capacity'], 'volume_units' => 'ml'];
                }
                $rows[] = $row;
            }
            DB::table($table)->insert($rows);
        }
    }

    /** @return array{ingredients:int, cocktails:int} */
    public function bar(int $barId, bool $linkCatalog = false): array
    {
        $changes = ['ingredients' => 0, 'cocktails' => 0];
        DB::transaction(function () use ($barId, $linkCatalog, &$changes): void {
            $bar = Bar::findOrFail($barId);
            $bar->repairNumericSlug();
            if ($bar->isDirty('slug')) {
                DB::table('bars')->where('id', $barId)->update(['slug' => $bar->slug]);
            }
            $ingredients = Ingredient::query()->where('bar_id', $barId)->with('tasteDescriptors')->get()->keyBy('id');
            foreach ($ingredients as $ingredient) {
                $ingredient->repairNumericSlug();
                if ($linkCatalog) {
                    $this->link($ingredient);
                }
                // Match HasManyAncestors' materialized path order. SQL row order
                // changes when the (bar_id, catalog_id) index is first populated.
                $path = $ingredient->getMaterializedPath()->toArray();
                $ancestors = array_filter(array_map($ingredients->get(...), $path));
                $ingredient->setRelation('ancestors', new Collection($ancestors));
                $changes['ingredients'] += $this->ingredient($ingredient);
            }

            Cocktail::query()->where('bar_id', $barId)
                ->with(['ingredients', 'method', 'glass', 'tags', 'utensils'])
                ->chunkById(100, function (Collection $cocktails) use ($ingredients, $linkCatalog, &$changes): void {
                    foreach ($cocktails as $cocktail) {
                        $cocktail->repairNumericSlug();
                        if ($linkCatalog) {
                            $this->link($cocktail);
                        }
                        foreach ($cocktail->ingredients as $line) {
                            $line->setRelation('ingredient', $ingredients->get($line->ingredient_id));
                        }
                        $changes['cocktails'] += $this->cocktail($cocktail);
                    }
                });
        });

        return $changes;
    }

    // Backfill only unambiguous starter records. A matching display name alone
    // is not proof of identity: the upstream catalog contains duplicate names.
    private function link(Cocktail|Ingredient $model): void
    {
        if ($model->catalog_id !== null) {
            return;
        }

        $suffix = '-' . $model->bar_id;
        if (!str_ends_with($model->slug, $suffix)) {
            return;
        }

        $id = Str::beforeLast($model->slug, $suffix);
        $section = $model->getTable();
        if (!preg_match('/^[a-zA-Z0-9_-]{1,160}$/D', $id)) {
            return;
        }

        $file = resource_path("data/data/$section/$id/data.json");
        if (!is_file($file)) {
            return;
        }
        $source = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        if ($source['_id'] === $id && $model->name === $source['name'] && $model->description === $source['description']
            && (!$model instanceof Cocktail || $model->instructions === $source['instructions'])) {
            $model->catalog_id = $id;
        }
    }

    public function ingredientAndRecipes(Ingredient $ingredient): void
    {
        $ingredient->load('tasteDescriptors', 'descendants');
        $affected = $ingredient->descendants->pluck('id')->push($ingredient->id);
        $unverified = $ingredient->zh['strength_unverified'] ?? false;
        $this->ingredient($ingredient);
        $ingredient->searchable();
        $this->refreshRecipes(
            Cocktail::query()->where('bar_id', $ingredient->bar_id)
                ->whereHas('ingredients', fn ($query) => $query->whereIn('ingredient_id', $affected)),
            recalculate: $ingredient->wasChanged('strength') || $unverified !== ($ingredient->zh['strength_unverified'] ?? false),
        );
    }

    /** @param \Illuminate\Support\Collection<int, int> $ids */
    public function refreshIds(int $barId, \Illuminate\Support\Collection $ids): void
    {
        if ($ids->isNotEmpty()) {
            $this->refreshRecipes(Cocktail::query()->where('bar_id', $barId)->whereKey($ids));
        }
    }

    /** @param Builder<Cocktail> $query */
    public function refreshRecipes(Builder $query, bool $recalculate = false): void
    {
        $query->with(self::RELATIONS)->chunkById(100, function (Collection $cocktails) use ($recalculate): void {
            foreach ($cocktails as $cocktail) {
                $this->cocktail($cocktail, $recalculate);
            }
            if (config('scout.driver')) {
                $cocktails->searchable();
            }
        });
    }

    public function cocktail(Cocktail $model, bool $recalculate = false): int
    {
        $model->loadMissing(self::RELATIONS);
        $this->translate($model);
        // The official pack includes cached ABVs. Resolve metrics only after all
        // ingredient strengths, recipe lines and the bar's method are available.
        if ($model->catalog_id !== null || $recalculate) {
            $model->volume_ml = $this->calculator->calculateVolume($model);
            if ($model->method !== null) {
                $model->abv = $this->calculator->calculateAbv($model);
                $model->calories = $this->calculator->calculateCalories($model);
            }
        }
        if ($model->ingredients->contains(static fn (CocktailIngredient $line): bool => $line->ingredient->catalog_id === null
            && ($line->ingredient->zh['strength_unverified'] ?? false))) {
            $model->abv = null;
        }
        $preparation = (new RecipePlan($model, $this->catalog))->compile();
        $edits = $model->knowledge_overrides;
        if (isset($edits['practice_water_ml'])) {
            // Reuse the prior plan as the snapshot of the practiced recipe lines.
            $method = [$model->cocktail_method_id, $model->method?->name, $model->method?->dilution_percentage];
            $previous = $model->preparation;
            if (isset($previous['practice_method']) && ($previous['practice_method'] !== $method
                || KnowledgeEdits::stepRows($model, $previous['steps']) === null)) {
                unset($edits['practice_water_ml']);
                $model->knowledge_overrides = $edits ?: null;
            } else {
                $preparation['practice_method'] = $method;
            }
        }
        $preparation['bases'] = $this->bases($model);
        $preparation['flavors'] = $this->flavors($model);
        $model->difficulty = $preparation['difficulty_profile']['level'];
        $model->preparation = $preparation;
        $model->search_terms = $this->cocktailTerms($model, $preparation);

        return $this->store($model);
    }

    private function ingredient(Ingredient $model): int
    {
        $this->translate($model);
        $zh = $model->zh;
        $terms = $this->catalog->read('terms');
        $words = [$model->name, $zh['name'] ?? null, $zh['category'] ?? null, ...($zh['aliases'] ?? []), ...($zh['flavor'] ?? [])];
        foreach ($model->tasteDescriptors as $descriptor) {
            $words[] = $descriptor->name;
            $words[] = $terms['taste_descriptors'][$descriptor->name] ?? null;
            $words[] = $terms['flavor_map'][$descriptor->name] ?? null;
        }
        $model->search_terms = self::keywords($words);

        return $this->store($model);
    }

    private function translate(Cocktail|Ingredient $model): void
    {
        $overrides = $model->knowledge_overrides ?? [];
        if ($model instanceof Ingredient && $model->wasChanged('strength') && isset($overrides['zh']['strength_unverified'])) {
            unset($overrides['zh']['strength_unverified']);
            $model->knowledge_overrides = array_filter($overrides) ?: null;
        }
        if ($model->catalog_id !== null && !$model->wasRecentlyCreated) {
            $changed = array_intersect(array_keys($model->getChanges()), ['name', 'description', 'instructions', 'garnish', 'color', 'strength']);
            if ($changed) {
                $overrides['source_edits'] = array_values(array_unique([...($overrides['source_edits'] ?? []), ...$changed]));
                $model->knowledge_overrides = $overrides;
            }
        }
        $model->zh = $this->catalog->translation($model->getTable(), $model->catalog_id, $overrides);
    }

    /**
     * Refresh the projection without changing upstream names, amounts, dates
     * or inventory. The HTTP editor explicitly sets its timestamp and author.
     */
    private function store(Cocktail|Ingredient $model): int
    {
        $dirty = $model->getDirty();
        if (!$dirty) {
            return 0;
        }

        $updated = DB::table($model->getTable())->where('bar_id', $model->bar_id)->where('id', $model->id)->update($dirty);
        $model->syncOriginal();

        return $updated;
    }

    /** @return list<string> */
    private function bases(Cocktail $model): array
    {
        $first = null;
        foreach ($model->ingredients as $line) {
            $ingredient = $line->ingredient;
            $family = array_values(array_filter([$ingredient->catalog_id, ...$ingredient->ancestors->pluck('catalog_id')->all()]));
            $first ??= $family;
            if (in_array('spirits', $family, true)) {
                return $family;
            }
        }

        return $first ?? [];
    }

    /** @return list<string> */
    private function flavors(Cocktail $model): array
    {
        $terms = $this->catalog->read('terms');
        $flavors = $model->zh['flavor'] ?? [];
        foreach ($model->tags as $tag) {
            $label = $terms['tags'][$tag->name] ?? $tag->name;
            if (in_array($label, $terms['flavors'], true)) {
                $flavors[] = $label;
            }
        }

        if (!$flavors) {
            foreach ($model->ingredients as $line) {
                $flavors = [...$flavors, ...array_slice($line->ingredient->zh['flavor'] ?? [], 0, 2)];
            }
            $flavors = array_slice(array_unique($flavors), 0, 6);
        }
        $flavors = array_diff($flavors, ['无酒精']);
        if ($model->abv !== null && (float) $model->abv === 0.0 && $model->ingredients->isNotEmpty()
            && $model->ingredients->every(static fn (CocktailIngredient $line): bool => $line->ingredient->strength === 0.0
                && !($line->ingredient->zh['strength_unverified'] ?? false))
        ) {
            $flavors[] = '无酒精';
        }

        return array_values(array_unique($flavors));
    }

    /**
     * @param array<string, mixed> $preparation
     */
    private function cocktailTerms(Cocktail $model, array $preparation): string
    {
        $zh = $model->zh;
        $gear = $this->catalog->read('gear');
        $techniques = $this->catalog->read('techniques');
        $terms = $this->catalog->read('terms');
        $words = [
            $model->name,
            $zh['name'] ?? null,
            ...($zh['aliases'] ?? []),
            ...$preparation['flavors'],
            ...$preparation['bases'],
            $model->glass?->name,
            $gear['glasses'][$model->glass?->name]['name'] ?? null,
            $model->method?->name,
            $gear['methods'][$model->method?->name]['name'] ?? null,
            [1 => '入门 Beginner', 2 => '进阶 Intermediate', 3 => '高级 Advanced'][$model->difficulty],
        ];
        foreach ($preparation['techniques'] as $technique) {
            $words[] = $techniques[$technique]['name'] ?? null;
            $words[] = $techniques[$technique]['en'] ?? $technique;
        }
        foreach ($preparation['tools'] as $tool) {
            $words[] = $tool;
            $words[] = $gear['utensils'][$tool]['name'] ?? null;
        }
        foreach ($model->tags as $tag) {
            $words[] = $tag->name;
            $words[] = $terms['tags'][$tag->name] ?? null;
        }
        foreach ($model->ingredients as $line) {
            foreach ([$line->ingredient, ...$line->ingredient->ancestors] as $ingredient) {
                $words[] = $ingredient->name;
                $words[] = $ingredient->zh['name'] ?? null;
                array_push($words, ...($ingredient->zh['aliases'] ?? []));
            }
        }

        return self::keywords($words);
    }

    /** @param array<int, string|null> $words */
    private static function keywords(array $words): string
    {
        $words = array_filter($words);
        foreach ($words as $word) {
            $words[] = strtr($word, ['’' => "'", '‘' => "'", "\u{00A0}" => ' ', '№' => 'No. ']);
        }
        return mb_strtolower(implode(' ', array_unique($words)));
    }
}
