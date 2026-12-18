<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;

/**
 * A single ingredient line inside an immutable iteration snapshot.
 * Keeps the historical ingredient name so trials stay readable even
 * after the ingredient is renamed or deleted.
 */
final readonly class WorkshopSnapshotIngredient
{
    public function __construct(
        public ?IngredientId $ingredientId,
        public ?string $ingredientName,
        public AmountWithUnits $amountWithUnits,
        public int $sortIndex,
        public bool $isOptional,
        public ?string $note,
    ) {
    }

    public static function fromDraftIngredient(WorkshopIngredient $ingredient, ?WorkshopIngredientInfo $info): self
    {
        return new self(
            ingredientId: $ingredient->ingredientId,
            ingredientName: $info?->name,
            amountWithUnits: $ingredient->amountWithUnits,
            sortIndex: $ingredient->sortIndex,
            isOptional: $ingredient->isOptional,
            note: $ingredient->note,
        );
    }

    /**
     * Hydrate from the persisted JSON snapshot row.
     *
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            ingredientId: self::getNullableInt($row, 'ingredient_id') !== null ? new IngredientId((int) self::getNullableInt($row, 'ingredient_id')) : null,
            ingredientName: self::getNullableString($row, 'ingredient_name'),
            amountWithUnits: AmountWithUnits::from(
                self::getFloat($row, 'amount'),
                Unit::from(self::getString($row, 'units', 'ml')),
            ),
            sortIndex: self::getInt($row, 'sort'),
            isOptional: self::getBool($row, 'optional'),
            note: self::getNullableString($row, 'note'),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getNullableInt(array $row, string $key): ?int
    {
        $value = $row[$key] ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getInt(array $row, string $key): int
    {
        return self::getNullableInt($row, $key) ?? 0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getNullableFloat(array $row, string $key): ?float
    {
        $value = $row[$key] ?? null;

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getFloat(array $row, string $key): float
    {
        return self::getNullableFloat($row, $key) ?? 0.0;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getNullableString(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;

        return is_string($value) ? $value : null;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getString(array $row, string $key, string $default): string
    {
        return self::getNullableString($row, $key) ?? $default;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function getBool(array $row, string $key): bool
    {
        $value = $row[$key] ?? null;

        return is_bool($value) ? $value : false;
    }

    /**
     * Persistable JSON snapshot row.
     *
     * @return array{ingredient_id: int|null, ingredient_name: string|null, amount: float, units: string, sort: int, optional: bool, note: string|null}
     */
    public function toArray(): array
    {
        return [
            'ingredient_id' => $this->ingredientId?->value,
            'ingredient_name' => $this->ingredientName,
            'amount' => $this->amountWithUnits->amountMin,
            'units' => $this->amountWithUnits->units->value,
            'sort' => $this->sortIndex,
            'optional' => $this->isOptional,
            'note' => $this->note,
        ];
    }
}
