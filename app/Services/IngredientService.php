<?php

declare(strict_types=1);

namespace Kami\Cocktail\Services;

use Illuminate\Log\LogManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Database\DatabaseManager;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Ingredient\ComplexIngredientResolver;

final readonly class IngredientService
{
    private const int SIMILAR_INGREDIENTS_MAX_LIMIT = 50;
    private const float DESCRIPTOR_SIGNAL_WEIGHT = 3.0;
    private const float SUBSTITUTION_SIGNAL_WEIGHT = 0.5;
    private const float PARENT_SIGNAL_WEIGHT = 1.5;
    private const float DISTILLERY_SIGNAL_WEIGHT = 0.5;
    private const float ORIGIN_SIGNAL_WEIGHT = 0.5;
    private const float STRENGTH_SIGNAL_WEIGHT = 1.0;

    public function __construct(
        private LogManager $log,
        private DatabaseManager $db,
        private ComplexIngredientResolver $complexIngredientResolver,
    ) {
    }

    /**
     * @return Collection<int, mixed>
     */
    public function getMainIngredientsOfCocktails(int $barId): Collection
    {
        return $this->db->table('cocktail_ingredients')
            ->selectRaw('cocktail_ingredients.ingredient_id, COUNT(cocktail_ingredients.cocktail_id) AS cocktails')
            ->join('cocktails', 'cocktails.id', '=', 'cocktail_ingredients.cocktail_id')
            ->where('sort', 1)
            ->where('cocktails.bar_id', $barId)
            ->groupBy('cocktail_id')
            ->orderBy('cocktails.name', 'desc')
            ->get();
    }

    /**
     * @param array<int> $existingIngredients
     * @return array<int, object>
     */
    public function getIngredientsOrderedByUnlockedCocktails(int $barId, array $existingIngredients): array
    {
        $ingredientIds = array_unique(array_merge(
            $existingIngredients,
            $this->resolveComplexIngredients($existingIngredients),
        ));
        $availableIngredientIds = array_fill_keys($ingredientIds, true);
        $availableIngredientAncestorIds = [];

        if ($ingredientIds !== []) {
            $availableIngredients = DB::table('ingredients')
                ->where('bar_id', $barId)
                ->whereIn('id', $ingredientIds)
                ->select('materialized_path')
                ->get();

            foreach ($availableIngredients as $availableIngredient) {
                if (!is_string($availableIngredient->materialized_path) || $availableIngredient->materialized_path === '') {
                    continue;
                }

                foreach (explode('/', trim($availableIngredient->materialized_path, '/')) as $ancestorId) {
                    if ($ancestorId === '') {
                        continue;
                    }

                    $availableIngredientAncestorIds[(int) $ancestorId] = true;
                }
            }
        }

        $barCocktails = Cocktail::where('bar_id', $barId)->with('ingredients')->get();

        // Count every missing required ingredient for each cocktail, not only
        // single-missing unlocks. Empty shelf then ranks by cocktail frequency.
        $potentialCocktails = [];
        foreach ($barCocktails as $barCocktail) {
            $missingIngredientIds = [];

            foreach ($barCocktail->ingredients as $cocktailIngredient) {
                if ($cocktailIngredient->optional
                    || isset($availableIngredientIds[$cocktailIngredient->ingredient_id])
                    || ($cocktailIngredient->is_specified === false && isset($availableIngredientAncestorIds[$cocktailIngredient->ingredient_id]))) {
                    continue;
                }

                $missingIngredientIds[$cocktailIngredient->ingredient_id] = true;
            }

            foreach (array_keys($missingIngredientIds) as $missingIngredientId) {
                $potentialCocktails[$missingIngredientId] = ($potentialCocktails[$missingIngredientId] ?? 0) + 1;
            }
        }

        if ($potentialCocktails === []) {
            return [];
        }

        $ingredients = DB::table('ingredients')
            ->where('bar_id', $barId)
            ->whereIn('id', array_keys($potentialCocktails))
            ->select('id', 'slug', 'name', 'zh->name as name_zh')
            ->get();

        return $ingredients
            ->map(fn (object $ingredient): object => (object) [
                'id' => $ingredient->id,
                'slug' => $ingredient->slug,
                'name' => $ingredient->name,
                'name_zh' => $ingredient->name_zh,
                'potential_cocktails' => $potentialCocktails[$ingredient->id] ?? 0,
            ])
            ->sort(function (object $left, object $right): int {
                if ($left->potential_cocktails === $right->potential_cocktails) {
                    return strcmp($left->name, $right->name);
                }

                return $right->potential_cocktails <=> $left->potential_cocktails;
            })
            ->values()
            ->all();
    }

    public function rebuildMaterializedPath(int $barId): void
    {
        $startTime = microtime(true);
        $ingredients = DB::table('ingredients')
            ->where('bar_id', $barId)
            ->select('id', 'parent_ingredient_id')
            ->get()
            ->keyBy('id');

        $paths = [];
        foreach ($ingredients as $ingredient) {
            if ($ingredient->parent_ingredient_id === null) {
                $paths[$ingredient->id] = null;
                continue;
            }

            $path = '';
            $current = $ingredient;
            while ($current && $current->parent_ingredient_id !== null) {
                $path = $current->parent_ingredient_id . '/' . $path;
                $current = $ingredients->get($current->parent_ingredient_id);
            }
            $paths[$ingredient->id] = $path;
        }

        $cases = [];
        $bindings = [];
        $ids = [];

        foreach ($paths as $id => $path) {
            $cases[] = "WHEN ? THEN ?";
            $bindings[] = $id;
            $bindings[] = $path;
            $ids[] = $id;
        }

        if (empty($ids)) {
            return;
        }

        $ids = implode(',', $ids);
        $cases = implode(' ', $cases);

        DB::update("UPDATE ingredients SET materialized_path = CASE id {$cases} END WHERE id IN ({$ids})", $bindings);

        $endTime = microtime(true);
        $this->log->info('[INGREDIENT_SERVICE] Rebuilt materialized path for ingredients for bar ' . $barId . ' in ' . round($endTime - $startTime, 6) . ' seconds.');
    }

    /**
     * Resolve complex ingredients that can be made with the given ingredient IDs.
     *
     * @param array<int> $ingredientIds
     * @return array<int>
     */
    public function resolveComplexIngredients(array $ingredientIds): array
    {
        return array_map(
            static fn (IngredientId $ingredientId): int => $ingredientId->value,
            $this->complexIngredientResolver->findMakeableMainIngredientIds(
                array_map(static fn (int $ingredientId): IngredientId => new IngredientId($ingredientId), $ingredientIds)
            )
        );
    }

    /**
     * Return the IDs of ingredients similar to the given reference
     * ingredient, ranked by similarity score in descending order. Equal
     * scores are ordered by case-insensitive ingredient name so identical
     * requests always produce identical orderings.
     *
     * Scoring signals (design decisions D3-D7):
     * - Descriptor overlap is asymmetric: the share of the reference's
     *   descriptors that the candidate also has, flat across groups.
     * - A substitution link in either direction gives a fixed boost.
     * - Sharing the reference's parent (sibling) gives a medium bonus.
     * - Exact `distillery` (medium) and `origin` (small) matches.
     * - Strength contributes a small closeness term.
     *
     * @return Collection<int, int>
     */
    public function getSimilarIngredients(Ingredient $reference, int $limit = 5): Collection
    {
        $limit = max(0, min($limit, self::SIMILAR_INGREDIENTS_MAX_LIMIT));

        $candidates = $this->getSimilarIngredientCandidates($reference);
        if ($limit === 0 || $candidates->isEmpty()) {
            return collect();
        }

        $reference->loadMissing('tasteDescriptors');
        $referenceDescriptorIds = $reference->tasteDescriptors->modelKeys();
        $substitutionLinkedIds = $this->getSubstituteIngredientIds($reference)
            ->merge($this->getSubstitutableIngredientIds($reference))
            ->unique()
            ->all();
        $referenceStrength = $reference->strength;

        $scoredCandidates = $candidates->map(function (Ingredient $candidate) use ($reference, $referenceDescriptorIds, $substitutionLinkedIds, $referenceStrength): array {
            $score = 0.0;

            if ($referenceDescriptorIds !== []) {
                $sharedDescriptorCount = count(array_intersect(
                    $candidate->tasteDescriptors->modelKeys(),
                    $referenceDescriptorIds,
                ));
                $score += self::DESCRIPTOR_SIGNAL_WEIGHT * ($sharedDescriptorCount / count($referenceDescriptorIds));
            }

            if (in_array($candidate->id, $substitutionLinkedIds, true)) {
                $score += self::SUBSTITUTION_SIGNAL_WEIGHT;
            }

            if ($reference->parent_ingredient_id !== null && $candidate->parent_ingredient_id === $reference->parent_ingredient_id) {
                $score += self::PARENT_SIGNAL_WEIGHT;
            }

            if (is_string($reference->distillery) && $reference->distillery === $candidate->distillery) {
                $score += self::DISTILLERY_SIGNAL_WEIGHT;
            }

            if (is_string($reference->origin) && $reference->origin === $candidate->origin) {
                $score += self::ORIGIN_SIGNAL_WEIGHT;
            }

            if ($referenceStrength !== null && $candidate->strength !== null) {
                $score += self::STRENGTH_SIGNAL_WEIGHT / (1 + abs($referenceStrength - $candidate->strength));
            }

            return ['id' => $candidate->id, 'score' => $score, 'name' => $candidate->name];
        });

        return $scoredCandidates
            ->sort(function (array $left, array $right): int {
                if ($left['score'] !== $right['score']) {
                    return $right['score'] <=> $left['score'];
                }

                return strcasecmp((string) $left['name'], (string) $right['name']);
            })
            ->slice(0, $limit)
            ->pluck('id')
            ->values();
    }

    /**
     * Find ingredients from the reference ingredient's bar that share at least
     * one similarity signal with it: a taste descriptor, the same parent
     * ingredient, the same distillery or a substitution link in either
     * direction. The reference itself and its ancestors and descendants in the
     * ingredient hierarchy are never returned.
     *
     * @return Collection<int, Ingredient>
     */
    public function getSimilarIngredientCandidates(Ingredient $reference): Collection
    {
        // The materialized path must reflect the current database state
        $reference->refresh();
        $reference->loadMissing('tasteDescriptors');

        $referenceDescriptorIds = $reference->tasteDescriptors->modelKeys();
        $substitutesForReference = $this->getSubstituteIngredientIds($reference);
        $substitutedByReference = $this->getSubstitutableIngredientIds($reference);

        if (
            $referenceDescriptorIds === []
            && $reference->parent_ingredient_id === null
            && !is_string($reference->distillery)
            && $substitutesForReference->isEmpty()
            && $substitutedByReference->isEmpty()
        ) {
            return collect();
        }

        // Descendant pattern ends with a separator, so only real descendants match
        $descendantPath = $reference->getMaterializedPath()->append($reference->id)->toStringPath();

        return Ingredient::query()
            ->where('bar_id', $reference->bar_id)
            ->where('ingredients.id', '!=', $reference->id)
            ->whereNotIn('ingredients.id', $reference->getMaterializedPath()->toArray())
            ->where(function ($query) use ($descendantPath): void {
                $query->whereNull('materialized_path')
                    ->orWhere('materialized_path', 'not like', $descendantPath . '%');
            })
            ->where(function ($query) use ($reference, $referenceDescriptorIds, $substitutesForReference, $substitutedByReference): void {
                if ($referenceDescriptorIds !== []) {
                    $query->whereHas('tasteDescriptors', function ($descriptorQuery) use ($referenceDescriptorIds): void {
                        $descriptorQuery->whereIn('taste_descriptors.id', $referenceDescriptorIds);
                    });
                }

                if ($reference->parent_ingredient_id !== null) {
                    $query->orWhere('parent_ingredient_id', $reference->parent_ingredient_id);
                }

                if (is_string($reference->distillery) && $reference->distillery !== '') {
                    $query->orWhere('distillery', $reference->distillery);
                }

                $query->orWhereIn('ingredients.id', $substitutesForReference)
                    ->orWhereIn('ingredients.id', $substitutedByReference);
            })
            ->with('tasteDescriptors')
            ->get();
    }

    /**
     * Ingredient IDs that are listed as a substitute of the reference
     * ingredient in any cocktail of the reference's bar.
     *
     * @return Collection<int, int|string>
     */
    private function getSubstituteIngredientIds(Ingredient $reference): Collection
    {
        return DB::table('cocktail_ingredient_substitutes')
            ->join('cocktail_ingredients', 'cocktail_ingredients.id', '=', 'cocktail_ingredient_substitutes.cocktail_ingredient_id')
            ->join('cocktails', 'cocktails.id', '=', 'cocktail_ingredients.cocktail_id')
            ->where('cocktails.bar_id', $reference->bar_id)
            ->where('cocktail_ingredients.ingredient_id', $reference->id)
            ->pluck('cocktail_ingredient_substitutes.ingredient_id');
    }

    /**
     * Ingredient IDs that the reference ingredient is listed as a substitute
     * for in any cocktail of the reference's bar.
     *
     * @return Collection<int, int|string>
     */
    private function getSubstitutableIngredientIds(Ingredient $reference): Collection
    {
        return DB::table('cocktail_ingredient_substitutes')
            ->join('cocktail_ingredients', 'cocktail_ingredients.id', '=', 'cocktail_ingredient_substitutes.cocktail_ingredient_id')
            ->join('cocktails', 'cocktails.id', '=', 'cocktail_ingredients.cocktail_id')
            ->where('cocktails.bar_id', $reference->bar_id)
            ->where('cocktail_ingredient_substitutes.ingredient_id', $reference->id)
            ->pluck('cocktail_ingredients.ingredient_id');
    }
}
