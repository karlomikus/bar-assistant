<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Workshop\WorkshopId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Common\RecordTimestamps;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use BarAssistant\Domain\Workshop\WorkshopIteration;
use Kami\Cocktail\Models\CocktailWorkshop as Model;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Workshop\CocktailWorkshopRepository;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;

final class EloquentCocktailWorkshopRepository implements CocktailWorkshopRepository
{
    #[\Override]
    public function findById(WorkshopId $id): ?CocktailWorkshop
    {
        $model = Model::query()
            ->with(['ingredients', 'iterations'])
            ->find($id->value);

        return $model === null ? null : self::map($model);
    }

    #[\Override]
    public function findManyByMembership(BarId $barId, MemberId $memberId): array
    {
        $models = Model::query()
            ->with(['ingredients'])
            ->where('bar_id', $barId->value)
            ->where('bar_membership_id', $memberId->value)
            ->orderByDesc('updated_at')
            ->get();

        $workshops = [];
        foreach ($models as $model) {
            $workshops[] = self::map($model);
        }

        return $workshops;
    }

    #[\Override]
    public function save(CocktailWorkshop $workshop): CocktailWorkshop
    {
        $model = Model::findOrNew($workshop->getId()?->value);

        $model->bar_id = $workshop->getBarId()->value;
        $model->bar_membership_id = $workshop->getMemberId()->value;
        $model->name = $workshop->getName()->toString();
        $model->notes = $workshop->getNotes();
        $model->cocktail_method_id = $workshop->getMethodId();
        $model->glass_id = $workshop->getGlassId();
        $model->parent_cocktail_id = $workshop->getParentCocktailId()?->value;
        $model->promoted_cocktail_id = $workshop->getPromotedCocktailId()?->value;
        $model->template_key = $workshop->getTemplateKey();

        $recordTimestamps = $workshop->getRecordTimestamps();
        if ($model->exists && $recordTimestamps->wasUpdated()) {
            $model->updated_at = $recordTimestamps->getUpdatedAt();
        }

        $model->save();

        $this->syncIngredients($model, $workshop);
        $this->syncIterations($model, $workshop);

        return self::map($model->refresh()->loadMissing(['ingredients', 'iterations']));
    }

    #[\Override]
    public function delete(WorkshopId $id): void
    {
        Model::query()->whereKey($id->value)->first()?->delete();
    }

    private static function map(Model $model): CocktailWorkshop
    {
        $ingredients = [];
        foreach ($model->ingredients as $ingredient) {
            $ingredients[] = WorkshopIngredient::create(
                ingredientId: $ingredient->ingredient_id !== null ? new IngredientId($ingredient->ingredient_id) : null,
                amountWithUnits: AmountWithUnits::from((float) $ingredient->amount, Unit::from($ingredient->units)),
                sortIndex: $ingredient->sort,
                isOptional: $ingredient->optional,
                note: $ingredient->note,
            );
        }

        $iterations = [];
        foreach ($model->iterations as $iteration) {
            $iterations[] = WorkshopIteration::create(
                version: $iteration->version,
                ingredientsSnapshot: array_map(
                    static fn (array $row): WorkshopSnapshotIngredient => WorkshopSnapshotIngredient::fromArray($row),
                    $iteration->ingredients_snapshot ?? [],
                ),
                methodId: $iteration->cocktail_method_id,
                glassId: $iteration->glass_id,
                abv: $iteration->abv !== null ? ABV::from($iteration->abv) : null,
                volumeMl: $iteration->volume_ml !== null ? Volume::from($iteration->volume_ml) : null,
                rating: $iteration->rating !== null ? (float) $iteration->rating : null,
                tastingNotes: $iteration->tasting_notes,
                recordTimestamps: RecordTimestamps::createdAt(self::toDateTimeImmutable($iteration->updated_at ?? $iteration->created_at) ?? new \DateTimeImmutable()),
            );
        }

        $recordTimestamps = RecordTimestamps::createdAt(self::toDateTimeImmutable($model->created_at) ?? new \DateTimeImmutable());
        if ($model->updated_at !== null) {
            $recordTimestamps = $recordTimestamps->updatedAt(self::toDateTimeImmutable($model->updated_at));
        }

        return CocktailWorkshop::rehydrate(
            id: $model->id,
            barId: new BarId($model->bar_id),
            memberId: new MemberId($model->bar_membership_id),
            name: Name::fromString($model->name),
            notes: $model->notes,
            methodId: $model->cocktail_method_id,
            glassId: $model->glass_id,
            parentCocktailId: $model->parent_cocktail_id !== null ? new CocktailId($model->parent_cocktail_id) : null,
            promotedCocktailId: $model->promoted_cocktail_id !== null ? new CocktailId($model->promoted_cocktail_id) : null,
            templateKey: $model->template_key,
            recordTimestamps: $recordTimestamps,
            ingredients: $ingredients,
            iterations: $iterations,
        );
    }

    private static function toDateTimeImmutable(\DateTimeInterface|string|null $value): ?\DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        return new \DateTimeImmutable($value);
    }

    private function syncIngredients(Model $model, CocktailWorkshop $workshop): void
    {
        $model->ingredients()->delete();

        $rows = [];
        foreach ($workshop->getIngredients() as $ingredient) {
            $rows[] = [
                'ingredient_id' => $ingredient->ingredientId?->value,
                'amount' => $ingredient->amountWithUnits->amountMin,
                'units' => $ingredient->amountWithUnits->units->value,
                'sort' => $ingredient->sortIndex,
                'optional' => $ingredient->isOptional,
                'note' => $ingredient->note,
            ];
        }

        if ($rows !== []) {
            $model->ingredients()->createMany($rows);
        }
    }

    private function syncIterations(Model $model, CocktailWorkshop $workshop): void
    {
        $versions = [];
        foreach ($workshop->getIterations() as $iteration) {
            $versions[] = $iteration->version;

            $model->iterations()->updateOrCreate(
                ['version' => $iteration->version],
                [
                    'cocktail_method_id' => $iteration->methodId,
                    'glass_id' => $iteration->glassId,
                    'abv' => $iteration->abv?->toFloat(),
                    'volume_ml' => $iteration->volumeMl?->toMl(),
                    'rating' => $iteration->rating,
                    'tasting_notes' => $iteration->tastingNotes,
                    'ingredients_snapshot' => array_map(
                        static fn (WorkshopSnapshotIngredient $snapshotIngredient): array => $snapshotIngredient->toArray(),
                        $iteration->ingredientsSnapshot,
                    ),
                    // The trial log is immutable: preserve the domain record timestamps
                    'created_at' => $iteration->recordTimestamps->getCreatedAt(),
                    'updated_at' => $iteration->recordTimestamps->getUpdatedAt() ?? $iteration->recordTimestamps->getCreatedAt(),
                ],
            );
        }

        // Remove iterations deleted from the aggregate
        $model->iterations()
            ->whereNotIn('version', $versions)
            ->delete();
    }
}
