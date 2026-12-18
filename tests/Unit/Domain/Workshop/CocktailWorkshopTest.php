<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Workshop;

use PHPUnit\Framework\TestCase;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Exception\DomainException;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use BarAssistant\Domain\Workshop\WorkshopIteration;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;

final class CocktailWorkshopTest extends TestCase
{
    private function makeIngredient(int $ingredientId, int $sort = 1): WorkshopIngredient
    {
        return WorkshopIngredient::create(
            ingredientId: new IngredientId($ingredientId),
            amountWithUnits: AmountWithUnits::from(45.0, Unit::from('ml')),
            sortIndex: $sort,
        );
    }

    private function makeWorkshop(): CocktailWorkshop
    {
        return CocktailWorkshop::create(
            barId: new BarId(1),
            memberId: new MemberId(5),
            name: Name::fromString('Test Draft'),
            notes: 'Some notes',
            methodId: 3,
            glassId: 4,
            parentCocktailId: new CocktailId(7),
            templateKey: 'sour',
            ingredients: [$this->makeIngredient(10)],
        );
    }

    public function test_create_sets_state_and_is_transient(): void
    {
        $workshop = $this->makeWorkshop();

        $this->assertTrue($workshop->isTransient());
        $this->assertNull($workshop->getId());
        $this->assertSame(1, $workshop->getBarId()->value);
        $this->assertSame(5, $workshop->getMemberId()->value);
        $this->assertSame('Test Draft', $workshop->getName()->toString());
        $this->assertSame('Some notes', $workshop->getNotes());
        $this->assertSame(3, $workshop->getMethodId());
        $this->assertSame(4, $workshop->getGlassId());
        $this->assertSame(7, $workshop->getParentCocktailId()?->value);
        $this->assertNull($workshop->getPromotedCocktailId());
        $this->assertSame('sour', $workshop->getTemplateKey());
        $this->assertCount(1, $workshop->getIngredients());
    }

    public function test_set_id_only_works_once(): void
    {
        $workshop = $this->makeWorkshop();

        $workshop->setId(new \BarAssistant\Domain\Workshop\WorkshopId(42));

        $this->assertFalse($workshop->isTransient());
        $this->assertSame(42, $workshop->getId()?->value);

        $this->expectException(DomainException::class);
        $workshop->setId(new \BarAssistant\Domain\Workshop\WorkshopId(43));
    }

    public function test_update_details_changes_state_and_touches_timestamp(): void
    {
        $workshop = $this->makeWorkshop();
        $workshop->setId(new \BarAssistant\Domain\Workshop\WorkshopId(1));

        $this->assertFalse($workshop->getRecordTimestamps()->wasUpdated());

        $workshop->updateDetails(
            name: Name::fromString('Renamed'),
            notes: null,
            methodId: null,
            glassId: null,
            parentCocktailId: null,
            templateKey: null,
        );

        $this->assertSame('Renamed', $workshop->getName()->toString());
        $this->assertNull($workshop->getNotes());
        $this->assertNull($workshop->getMethodId());
        $this->assertTrue($workshop->getRecordTimestamps()->wasUpdated());
    }

    public function test_set_ingredients_replaces_the_whole_collection(): void
    {
        $workshop = $this->makeWorkshop();

        $workshop->setIngredients([$this->makeIngredient(30, 1), $this->makeIngredient(40, 2)]);

        $this->assertEqualsCanonicalizing([30, 40], $workshop->getFilledIngredientIds());
    }

    public function test_get_filled_ingredient_ids_skips_unfilled_slots(): void
    {
        $workshop = $this->makeWorkshop();

        $workshop->setIngredients([
            $this->makeIngredient(30, 1),
            WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(15.0, Unit::from('ml')), sortIndex: 2),
        ]);

        $this->assertSame([30], $workshop->getFilledIngredientIds());
    }

    public function test_link_promoted_cocktail(): void
    {
        $workshop = $this->makeWorkshop();
        $this->assertNull($workshop->getPromotedCocktailId());

        $workshop->linkPromotedCocktail(new CocktailId(123));

        $this->assertSame(123, $workshop->getPromotedCocktailId()?->value);
    }

    public function test_iteration_versions(): void
    {
        $workshop = $this->makeWorkshop();
        $this->assertSame(1, $workshop->nextIterationVersion());

        $workshop->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));
        $workshop->addIteration(WorkshopIteration::create(version: 3, ingredientsSnapshot: []));

        $this->assertSame(4, $workshop->nextIterationVersion());
        $this->assertCount(2, $workshop->getIterations());
        $this->assertSame([1, 3], array_map(fn ($i) => $i->version, $workshop->getIterations()));
    }

    public function test_add_iteration_rejects_duplicate_version(): void
    {
        $workshop = $this->makeWorkshop();
        $workshop->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));

        $this->expectException(DomainException::class);

        $workshop->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));
    }

    public function test_update_iteration_modifies_notes_and_rating(): void
    {
        $workshop = $this->makeWorkshop();
        $workshop->addIteration(WorkshopIteration::create(
            version: 1,
            ingredientsSnapshot: [],
            tastingNotes: 'Original',
            rating: 3.0,
        ));

        $workshop->updateIteration(1, 'Updated', 4.5);

        $iteration = $workshop->findIteration(1);
        $this->assertNotNull($iteration);
        $this->assertSame('Updated', $iteration->tastingNotes);
        $this->assertSame(4.5, $iteration->rating);
        $this->assertTrue($iteration->recordTimestamps->wasUpdated());
    }

    public function test_update_iteration_throws_for_unknown_version(): void
    {
        $workshop = $this->makeWorkshop();

        $this->expectException(DomainException::class);

        $workshop->updateIteration(99, 'Nope', null);
    }

    public function test_remove_iteration(): void
    {
        $workshop = $this->makeWorkshop();
        $workshop->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));
        $workshop->addIteration(WorkshopIteration::create(version: 2, ingredientsSnapshot: []));

        $workshop->removeIteration(1);

        $this->assertSame([2], array_map(fn ($i) => $i->version, $workshop->getIterations()));
        $this->assertNull($workshop->findIteration(1));
    }

    public function test_remove_iteration_throws_for_unknown_version(): void
    {
        $workshop = $this->makeWorkshop();

        $this->expectException(DomainException::class);

        $workshop->removeIteration(99);
    }
}

final class WorkshopSnapshotIngredientTest extends TestCase
{
    public function test_from_draft_ingredient_uses_info_for_name(): void
    {
        $ingredient = WorkshopIngredient::create(
            ingredientId: new IngredientId(10),
            amountWithUnits: AmountWithUnits::from(45.0, Unit::from('ml')),
            sortIndex: 1,
            isOptional: false,
            note: 'Rittenhouse',
        );
        $info = new WorkshopIngredientInfo(10, 'Rye Whiskey', null, null, ABV::from(40.0), []);

        $snapshot = WorkshopSnapshotIngredient::fromDraftIngredient($ingredient, $info);

        $this->assertSame(10, $snapshot->ingredientId?->value);
        $this->assertSame('Rye Whiskey', $snapshot->ingredientName);
        $this->assertSame(45.0, $snapshot->amountWithUnits->amountMin);
        $this->assertSame('ml', $snapshot->amountWithUnits->units->value);
        $this->assertSame(1, $snapshot->sortIndex);
        $this->assertFalse($snapshot->isOptional);
        $this->assertSame('Rittenhouse', $snapshot->note);
    }

    public function test_from_draft_ingredient_without_info_keeps_null_name(): void
    {
        $ingredient = WorkshopIngredient::create(ingredientId: new IngredientId(10), amountWithUnits: AmountWithUnits::from(45.0, Unit::from('ml')));

        $snapshot = WorkshopSnapshotIngredient::fromDraftIngredient($ingredient, null);

        $this->assertNull($snapshot->ingredientName);
    }

    public function test_to_array_and_from_array_round_trip(): void
    {
        $original = new WorkshopSnapshotIngredient(
            ingredientId: new IngredientId(10),
            ingredientName: 'Rye Whiskey',
            amountWithUnits: AmountWithUnits::from(45.5, Unit::from('ml')),
            sortIndex: 2,
            isOptional: true,
            note: null,
        );

        $hydrated = WorkshopSnapshotIngredient::fromArray($original->toArray());

        $this->assertSame(10, $hydrated->ingredientId?->value);
        $this->assertSame('Rye Whiskey', $hydrated->ingredientName);
        $this->assertSame(45.5, $hydrated->amountWithUnits->amountMin);
        $this->assertSame('ml', $hydrated->amountWithUnits->units->value);
        $this->assertSame(2, $hydrated->sortIndex);
        $this->assertTrue($hydrated->isOptional);
        $this->assertNull($hydrated->note);
        $this->assertEquals($original->toArray(), $hydrated->toArray());
    }

    public function test_from_array_tolerates_missing_keys(): void
    {
        $snapshot = WorkshopSnapshotIngredient::fromArray([
            'ingredient_id' => null,
            'amount' => 15,
            'units' => 'ml',
        ]);

        $this->assertNull($snapshot->ingredientId);
        $this->assertNull($snapshot->ingredientName);
        $this->assertSame(15.0, $snapshot->amountWithUnits->amountMin);
        $this->assertSame('ml', $snapshot->amountWithUnits->units->value);
        $this->assertSame(0, $snapshot->sortIndex);
        $this->assertFalse($snapshot->isOptional);
        $this->assertNull($snapshot->note);
    }
}
