<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use BarAssistant\Domain\Bar\BarId;
use Illuminate\Support\Facades\DB;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Color;
use Kami\Cocktail\Models\Bar as BarModel;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Bar\StandardDrinkRegion;
use Kami\Cocktail\Models\Cocktail as CocktailModel;
use Kami\Cocktail\Models\Ingredient as IngredientModel;
use BarAssistant\Domain\Workshop\WorkshopIngredientInfo;
use BarAssistant\Domain\Workshop\WorkshopCandidateCocktail;
use BarAssistant\Domain\Workshop\WorkshopAnalysisRepository;
use BarAssistant\Domain\Workshop\WorkshopCandidateIngredient;

final class EloquentWorkshopAnalysisRepository implements WorkshopAnalysisRepository
{
    #[\Override]
    public function findCandidateCocktails(BarId $barId): array
    {
        $models = CocktailModel::query()
            ->where('bar_id', $barId->value)
            ->with(['ingredients.ingredient'])
            ->get();

        $candidates = [];
        foreach ($models as $model) {
            $ingredients = [];
            foreach ($model->ingredients as $cocktailIngredient) {
                $ingredients[] = new WorkshopCandidateIngredient(
                    ingredientId: $cocktailIngredient->ingredient_id,
                    name: $cocktailIngredient->ingredient->name ?? '',
                    sort: $cocktailIngredient->sort,
                    isOptional: $cocktailIngredient->optional,
                    amountWithUnits: $cocktailIngredient->amount !== null && $cocktailIngredient->units !== null
                        ? AmountWithUnits::from((float) $cocktailIngredient->amount, Unit::from($cocktailIngredient->units))
                        : null,
                );
            }

            $candidates[] = new WorkshopCandidateCocktail(
                cocktailId: new CocktailId($model->id),
                name: Name::fromString($model->name),
                ingredients: $ingredients,
            );
        }

        return $candidates;
    }

    #[\Override]
    public function findIngredientInfos(BarId $barId): array
    {
        $models = IngredientModel::query()
            ->where('bar_id', $barId->value)
            ->with(['tasteDescriptors'])
            ->get();

        $infos = [];
        foreach ($models as $model) {
            $infos[$model->id] = new WorkshopIngredientInfo(
                ingredientId: $model->id,
                name: $model->name,
                color: $model->color ? Color::fromHexString($model->color) : null,
                parentIngredientId: $model->parent_ingredient_id,
                abv: ABV::from((float) $model->strength),
                tasteDescriptors: $model->tasteDescriptors->pluck('name')->all(),
            );
        }

        return $infos;
    }

    #[\Override]
    public function findParentIngredientIds(BarId $barId): array
    {
        return IngredientModel::query()
            ->where('bar_id', $barId->value)
            ->pluck('parent_ingredient_id', 'id')
            ->all();
    }

    #[\Override]
    public function findSubstituteMap(BarId $barId): array
    {
        $rows = DB::table('cocktail_ingredient_substitutes as cis')
            ->join('cocktail_ingredients as ci', 'ci.id', '=', 'cis.cocktail_ingredient_id')
            ->join('cocktails as c', 'c.id', '=', 'ci.cocktail_id')
            ->where('c.bar_id', $barId->value)
            ->distinct()
            ->get(['ci.ingredient_id as main_ingredient_id', 'cis.ingredient_id as substitute_ingredient_id']);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->main_ingredient_id][] = (int) $row->substitute_ingredient_id;
            $map[(int) $row->substitute_ingredient_id][] = (int) $row->main_ingredient_id;
        }

        return array_map(static fn (array $ids): array => array_values(array_unique($ids)), $map);
    }

    #[\Override]
    public function findBarShelfIngredientIds(BarId $barId): array
    {
        $shelfIds = DB::table('bar_ingredients')
            ->where('bar_id', $barId->value)
            ->pluck('ingredient_id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        $shelfSet = array_flip($shelfIds);

        // Add "makeable" complex ingredients: every part is stocked
        $parts = DB::table('complex_ingredients as cpx')
            ->join('ingredients as main', 'main.id', '=', 'cpx.main_ingredient_id')
            ->where('main.bar_id', $barId->value)
            ->get(['cpx.main_ingredient_id as main_ingredient_id', 'cpx.ingredient_id as part_ingredient_id']);

        $partsByMain = [];
        foreach ($parts as $part) {
            $partsByMain[(int) $part->main_ingredient_id][] = (int) $part->part_ingredient_id;
        }

        foreach ($partsByMain as $mainIngredientId => $partIds) {
            if (isset($shelfSet[$mainIngredientId])) {
                continue;
            }

            $makeable = true;
            foreach ($partIds as $partId) {
                if (!isset($shelfSet[$partId])) {
                    $makeable = false;

                    break;
                }
            }

            if ($makeable) {
                $shelfIds[] = $mainIngredientId;
                $shelfSet[$mainIngredientId] = true;
            }
        }

        return $shelfIds;
    }

    #[\Override]
    public function findStandardDrinkRegion(BarId $barId): StandardDrinkRegion
    {
        $settings = BarModel::query()->whereKey($barId->value)->value('settings');
        $region = is_array($settings) ? ($settings['standard_drink_region'] ?? null) : null;

        return is_string($region) ? (StandardDrinkRegion::tryFrom($region) ?? StandardDrinkRegion::default()) : StandardDrinkRegion::default();
    }
}
