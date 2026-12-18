<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure;

use Tests\TestCase;
use DateTimeImmutable;
use Kami\Cocktail\Models\Glass;
use BarAssistant\Domain\Bar\BarId;
use Kami\Cocktail\Models\Cocktail;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use Kami\Cocktail\Models\Ingredient;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Common\Volume;
use Kami\Cocktail\Models\BarMembership;
use Kami\Cocktail\Models\CocktailMethod;
use BarAssistant\Domain\Workshop\WorkshopId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Common\RecordTimestamps;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use BarAssistant\Domain\Workshop\WorkshopIteration;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Domain\Bar\MemberId as MemberIdAlias;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;
use Kami\Cocktail\Infrastructure\EloquentCocktailWorkshopRepository;

final class EloquentCocktailWorkshopRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private BarMembership $membership;
    private EloquentCocktailWorkshopRepository $repository;
    private Ingredient $ingredientBase;
    private Ingredient $ingredientAcid;
    private Ingredient $ingredientThird;

    protected function setUp(): void
    {
        parent::setUp();

        $this->membership = $this->setupBarMembership();
        $this->repository = new EloquentCocktailWorkshopRepository();

        $this->ingredientBase = Ingredient::factory()->for($this->membership->bar)->create();
        $this->ingredientAcid = Ingredient::factory()->for($this->membership->bar)->create();
        $this->ingredientThird = Ingredient::factory()->for($this->membership->bar)->create();
    }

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
            barId: new BarId($this->membership->bar_id),
            memberId: new MemberId($this->membership->id),
            name: Name::fromString('Test Draft'),
            notes: 'Draft notes',
            methodId: null,
            glassId: null,
            parentCocktailId: null,
            templateKey: 'sour',
            ingredients: [
                $this->makeIngredient($this->ingredientAcid->id, 2),
                $this->makeIngredient($this->ingredientBase->id, 1),
            ],
        );
    }

    public function test_it_returns_null_for_non_existent_workshop(): void
    {
        $this->assertNull($this->repository->findById(new WorkshopId(9999)));
    }

    public function test_it_saves_and_round_trips_a_workshop(): void
    {
        $workshop = $this->makeWorkshop();

        $saved = $this->repository->save($workshop);

        $this->assertNotNull($saved->getId());

        $loaded = $this->repository->findById(new WorkshopId($saved->getId()?->value ?? 0));

        $this->assertNotNull($loaded);
        $this->assertSame('Test Draft', $loaded->getName()->toString());
        $this->assertSame('Draft notes', $loaded->getNotes());
        $this->assertSame('sour', $loaded->getTemplateKey());
        $this->assertSame($this->membership->bar_id, $loaded->getBarId()->value);
        $this->assertSame($this->membership->id, $loaded->getMemberId()->value);

        // Ingredients are restored sorted by sort index
        $this->assertCount(2, $loaded->getIngredients());
        $this->assertSame(1, $loaded->getIngredients()[0]->sortIndex);
        $this->assertSame($this->ingredientBase->id, $loaded->getIngredients()[0]->ingredientId?->value);
        $this->assertSame(45.0, $loaded->getIngredients()[0]->amountWithUnits->amountMin);
        $this->assertSame('ml', $loaded->getIngredients()[0]->amountWithUnits->units->value);

        $this->assertDatabaseHas('cocktail_workshops', [
            'id' => $saved->getId()?->value,
            'bar_id' => $this->membership->bar_id,
            'bar_membership_id' => $this->membership->id,
            'name' => 'Test Draft',
        ]);
    }

    public function test_it_saves_unfilled_ingredient_slots(): void
    {
        $workshop = CocktailWorkshop::create(
            barId: new BarId($this->membership->bar_id),
            memberId: new MemberId($this->membership->id),
            name: Name::fromString('Template Draft'),
            ingredients: [
                WorkshopIngredient::create(ingredientId: null, amountWithUnits: AmountWithUnits::from(15.0, Unit::from('ml')), sortIndex: 1),
            ],
        );

        $saved = $this->repository->save($workshop);
        $loaded = $this->repository->findById(new WorkshopId($saved->getId()?->value ?? 0));

        $this->assertNotNull($loaded);
        $this->assertCount(1, $loaded->getIngredients());
        $this->assertNull($loaded->getIngredients()[0]->ingredientId);
        $this->assertSame([15.0], [0 => $loaded->getIngredients()[0]->amountWithUnits->amountMin]);
    }

    public function test_it_updates_ingredients_replacing_removed_rows(): void
    {
        $saved = $this->repository->save($this->makeWorkshop());

        $saved->setIngredients([$this->makeIngredient($this->ingredientThird->id, 1)]);

        $this->repository->save($saved);

        $this->assertDatabaseMissing('cocktail_workshop_ingredients', ['ingredient_id' => $this->ingredientAcid->id]);
        $this->assertDatabaseMissing('cocktail_workshop_ingredients', ['ingredient_id' => $this->ingredientBase->id]);
        $this->assertDatabaseHas('cocktail_workshop_ingredients', ['ingredient_id' => $this->ingredientThird->id, 'sort' => 1]);
    }

    public function test_it_round_trips_iterations_with_typed_snapshots(): void
    {
        $saved = $this->repository->save($this->makeWorkshop());

        $saved->addIteration(WorkshopIteration::create(
            version: 1,
            ingredientsSnapshot: [
                new WorkshopSnapshotIngredient(
                    ingredientId: new IngredientId($this->ingredientBase->id),
                    ingredientName: 'Rye Whiskey',
                    amountWithUnits: AmountWithUnits::from(45.0, Unit::from('ml')),
                    sortIndex: 1,
                    isOptional: false,
                    note: null,
                ),
            ],
            abv: ABV::from(24.5),
            volumeMl: Volume::from(45.0),
            rating: 4.5,
            tastingNotes: 'Nice, too sweet',
            recordTimestamps: RecordTimestamps::createdAt(new DateTimeImmutable('2026-12-14 10:00:00')),
        ));

        $this->repository->save($saved);

        $this->assertDatabaseHas('cocktail_workshop_iterations', [
            'cocktail_workshop_id' => $saved->getId()?->value,
            'version' => 1,
            'abv' => 24.5,
            'volume_ml' => 45.0,
            'rating' => 4.5,
            'tasting_notes' => 'Nice, too sweet',
        ]);

        $loaded = $this->repository->findById(new WorkshopId($saved->getId()?->value ?? 0));
        $iteration = $loaded?->findIteration(1);

        $this->assertNotNull($iteration);
        $this->assertSame(24.5, $iteration->abv?->toFloat());
        $this->assertSame(4.5, $iteration->rating);
        $this->assertSame('Nice, too sweet', $iteration->tastingNotes);
        $this->assertCount(1, $iteration->ingredientsSnapshot);
        $this->assertInstanceOf(WorkshopSnapshotIngredient::class, $iteration->ingredientsSnapshot[0]);
        $this->assertSame('Rye Whiskey', $iteration->ingredientsSnapshot[0]->ingredientName);
        $this->assertSame('2026-12-14 10:00:00', $iteration->recordTimestamps->getCreatedAt()->format('Y-m-d H:i:s'));
    }

    public function test_it_deletes_iterations_removed_from_the_aggregate(): void
    {
        $saved = $this->repository->save($this->makeWorkshop());

        $saved->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));
        $saved->addIteration(WorkshopIteration::create(version: 2, ingredientsSnapshot: []));
        $this->repository->save($saved);

        $saved->removeIteration(1);
        $this->repository->save($saved);

        $this->assertDatabaseMissing('cocktail_workshop_iterations', ['version' => 1]);
        $this->assertDatabaseHas('cocktail_workshop_iterations', ['version' => 2]);
    }

    public function test_it_updates_iteration_tasting_notes(): void
    {
        $saved = $this->repository->save($this->makeWorkshop());
        $saved->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: [], tastingNotes: 'First', rating: 3.0));
        $this->repository->save($saved);

        $saved->updateIteration(1, 'Second', 4.0);
        $this->repository->save($saved);

        $this->assertDatabaseHas('cocktail_workshop_iterations', [
            'cocktail_workshop_id' => $saved->getId()?->value,
            'version' => 1,
            'tasting_notes' => 'Second',
            'rating' => 4.0,
        ]);
    }

    public function test_find_many_by_membership_filters_by_bar_and_member(): void
    {
        $otherMembership = BarMembership::factory()->create();

        $this->repository->save($this->makeWorkshop());

        // Draft owned by another member in another bar is not returned
        $foreignWorkshop = CocktailWorkshop::create(
            barId: new BarId($otherMembership->bar_id),
            memberId: new MemberId($otherMembership->id),
            name: Name::fromString('Foreign Draft'),
        );
        $this->repository->save($foreignWorkshop);

        $results = $this->repository->findManyByMembership(
            new BarId($this->membership->bar_id),
            new MemberIdAlias($this->membership->id),
        );

        $this->assertCount(1, $results);
        $this->assertSame('Test Draft', $results[0]->getName()->toString());
    }

    public function test_it_deletes_a_workshop_and_cascades(): void
    {
        $saved = $this->repository->save($this->makeWorkshop());
        $saved->addIteration(WorkshopIteration::create(version: 1, ingredientsSnapshot: []));
        $this->repository->save($saved);

        $workshopId = $saved->getId()?->value ?? 0;

        $this->repository->delete(new WorkshopId($workshopId));

        $this->assertNull($this->repository->findById(new WorkshopId($workshopId)));
        $this->assertDatabaseMissing('cocktail_workshop_ingredients', ['cocktail_workshop_id' => $workshopId]);
        $this->assertDatabaseMissing('cocktail_workshop_iterations', ['cocktail_workshop_id' => $workshopId]);
    }

    public function test_it_maps_method_glass_and_cocktail_links(): void
    {
        $method = CocktailMethod::factory()->for($this->membership->bar)->create();
        $glass = Glass::factory()->for($this->membership->bar)->create();
        $parentCocktail = Cocktail::factory()->for($this->membership->bar)->create();

        $workshop = CocktailWorkshop::create(
            barId: new BarId($this->membership->bar_id),
            memberId: new MemberId($this->membership->id),
            name: Name::fromString('Linked Draft'),
            methodId: $method->id,
            glassId: $glass->id,
            parentCocktailId: new \BarAssistant\Domain\Cocktail\CocktailId($parentCocktail->id),
        );

        $saved = $this->repository->save($workshop);
        $loaded = $this->repository->findById(new WorkshopId($saved->getId()?->value ?? 0));

        $this->assertNotNull($loaded);
        $this->assertSame($method->id, $loaded->getMethodId());
        $this->assertSame($glass->id, $loaded->getGlassId());
        $this->assertSame($parentCocktail->id, $loaded->getParentCocktailId()?->value);
    }
}
