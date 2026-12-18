<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Workshop;

use PHPUnit\Framework\TestCase;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Cocktail\Glass;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Workshop\WorkshopId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Cocktail\CocktailMethod;
use BarAssistant\Domain\Common\RecordTimestamps;
use Tests\Infrastructure\InMemoryGlassRepository;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use Tests\Infrastructure\InMemoryCocktailRepository;
use Tests\Infrastructure\InMemoryTransactionManager;
use BarAssistant\Application\Cocktail\CocktailService;
use BarAssistant\Application\Workshop\WorkshopService;
use BarAssistant\Application\Workshop\DTO\SaveWorkshop;
use BarAssistant\Application\Workshop\WorkshopAnalyzer;
use BarAssistant\Domain\Workshop\WorkshopIngredientInfo;
use BarAssistant\Application\Workshop\DTO\AnalyzeWorkshop;
use Tests\Infrastructure\InMemoryCocktailMethodRepository;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;
use Tests\Infrastructure\InMemoryCocktailWorkshopRepository;
use Tests\Infrastructure\InMemoryWorkshopAnalysisRepository;
use BarAssistant\Application\Exception\EntityNotFoundException;
use BarAssistant\Application\Workshop\DTO\WorkshopAnalysisResult;
use BarAssistant\Application\Workshop\DTO\WorkshopIngredientInput;

final class WorkshopServiceTest extends TestCase
{
    private InMemoryCocktailWorkshopRepository $workshopRepository;
    private InMemoryWorkshopAnalysisRepository $analysisRepository;
    private InMemoryCocktailRepository $cocktailRepository;
    private InMemoryCocktailMethodRepository $methodRepository;
    private InMemoryGlassRepository $glassRepository;
    private InMemoryTransactionManager $transactionManager;
    private WorkshopService $service;

    protected function setUp(): void
    {
        $this->workshopRepository = new InMemoryCocktailWorkshopRepository();
        $this->analysisRepository = new InMemoryWorkshopAnalysisRepository();
        $this->cocktailRepository = new InMemoryCocktailRepository();
        $this->methodRepository = new InMemoryCocktailMethodRepository();
        $this->glassRepository = new InMemoryGlassRepository();
        $this->transactionManager = new InMemoryTransactionManager();

        $cocktailService = new CocktailService($this->cocktailRepository);
        $analyzer = new WorkshopAnalyzer($this->analysisRepository, $this->methodRepository, $this->glassRepository);

        $this->service = new WorkshopService(
            $this->workshopRepository,
            $this->transactionManager,
            $cocktailService,
            $this->analysisRepository,
            $this->methodRepository,
            $analyzer,
        );
    }

    private function makeSaveRequest(string $name = 'Test Draft'): SaveWorkshop
    {
        return new SaveWorkshop(
            barId: 1,
            memberId: 5,
            name: $name,
            notes: 'Notes',
            methodId: null,
            glassId: null,
            parentCocktailId: null,
            templateKey: 'sour',
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 45.0, units: 'ml', sort: 1),
                new WorkshopIngredientInput(ingredientId: null, amount: 15.0, units: 'ml', sort: 2, note: 'unfilled'),
            ],
        );
    }

    public function test_create_workshop_persists_aggregate_with_id(): void
    {
        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $this->assertNotNull($workshop);
        $this->assertSame('Test Draft', $workshop->getName()->toString());
        $this->assertSame(1, $workshop->getBarId()->value);
        $this->assertSame(5, $workshop->getMemberId()->value);
        $this->assertSame('sour', $workshop->getTemplateKey());
        $this->assertCount(2, $workshop->getIngredients());
    }

    public function test_update_workshop_replaces_state(): void
    {
        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());

        $this->service->updateWorkshop($workshopId, new SaveWorkshop(
            barId: 1,
            memberId: 5,
            name: 'Renamed Draft',
            notes: null,
            methodId: 3,
            glassId: 4,
            parentCocktailId: null,
            templateKey: null,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 30, amount: 30.0, units: 'ml', sort: 1),
            ],
        ));

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $this->assertNotNull($workshop);
        $this->assertSame('Renamed Draft', $workshop->getName()->toString());
        $this->assertSame(3, $workshop->getMethodId());
        $this->assertSame(4, $workshop->getGlassId());
        $this->assertEqualsCanonicalizing([30], $workshop->getFilledIngredientIds());
    }

    public function test_delete_workshop(): void
    {
        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());

        $this->service->deleteWorkshop($workshopId);

        $this->assertNull($this->workshopRepository->findById(new WorkshopId($workshopId)));
    }

    public function test_unknown_workshop_throws_entity_not_found(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->service->updateWorkshop(999, $this->makeSaveRequest());
    }

    public function test_log_iteration_snapshots_current_spec_with_names_and_metrics(): void
    {
        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Rye Whiskey', null, null, ABV::from(40.0), []),
        ];

        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());

        $version = $this->service->logIteration($workshopId, 'First try', 3.5);

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $this->assertNotNull($workshop);

        $iteration = $workshop->findIteration($version);
        $this->assertNotNull($iteration);
        $this->assertSame(1, $iteration->version);
        $this->assertSame('First try', $iteration->tastingNotes);
        $this->assertSame(3.5, $iteration->rating);

        // Snapshot has typed rows, including the unfilled slot, with names from ingredient info
        $this->assertCount(2, $iteration->ingredientsSnapshot);
        $this->assertInstanceOf(WorkshopSnapshotIngredient::class, $iteration->ingredientsSnapshot[0]);
        $this->assertSame('Rye Whiskey', $iteration->ingredientsSnapshot[0]->ingredientName);
        $this->assertNull($iteration->ingredientsSnapshot[1]->ingredientId);

        // 45 ml + 15 ml, no dilution -> volume 60 ml, abv null
        $this->assertSame(60.0, $iteration->volumeMl?->toMl());
        $this->assertNull($iteration->abv);

        // Second log bumps the version
        $second = $this->service->logIteration($workshopId, 'Second try', null);
        $this->assertSame(2, $second);
    }

    public function test_log_iteration_computes_abv_with_method_dilution(): void
    {
        $method = CocktailMethod::create(
            barId: new BarId(1),
            name: Name::fromString('Shake'),
            dilution: Dilution::fromFloat(25.0),
            recordTimestamps: RecordTimestamps::createdNow(),
        );
        $this->methodRepository->save($method);
        $methodId = $method->getId()?->value;

        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Rye Whiskey', null, null, ABV::from(40.0), []),
        ];

        $workshopId = $this->service->createWorkshop(new SaveWorkshop(
            barId: 1,
            memberId: 5,
            name: 'Test Draft',
            methodId: $methodId,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 40.0, units: 'ml', sort: 1),
            ],
        ));

        $version = $this->service->logIteration($workshopId, null, null);

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $iteration = $workshop?->findIteration($version);

        // 40 ml @ 40% with 25% dilution -> 50 ml diluted, abv 32.0
        // volume_ml stores the pre-dilution spec volume; abv proves the
        // dilution was applied (undiluted abv would be 40.0)
        $this->assertNotNull($iteration);
        $this->assertSame(32.0, $iteration->abv?->toFloat());
        $this->assertSame(40.0, $iteration->volumeMl?->toMl());
    }

    public function test_update_and_delete_iteration(): void
    {
        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());
        $this->service->logIteration($workshopId, 'First', 3.0);

        $this->service->updateIteration($workshopId, 1, 'Edited', 4.0);

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $iteration = $workshop?->findIteration(1);
        $this->assertSame('Edited', $iteration?->tastingNotes);
        $this->assertSame(4.0, $iteration?->rating);

        $this->service->deleteIteration($workshopId, 1);

        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $this->assertNull($workshop?->findIteration(1));
    }

    public function test_promote_creates_cocktail_and_links_it_back(): void
    {
        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Rye Whiskey', null, null, ABV::from(40.0), []),
        ];

        $workshopId = $this->service->createWorkshop($this->makeSaveRequest());

        $result = $this->service->promoteToCocktail($workshopId, userId: 7);

        $this->assertSame(1, $this->transactionManager->transactionsStarted);

        // Cocktail created with draft data
        $cocktail = $this->cocktailRepository->findById(new \BarAssistant\Domain\Cocktail\CocktailId($result->id));
        $this->assertNotNull($cocktail);
        $this->assertSame('Test Draft', $cocktail->getName()->toString());
        $this->assertSame('Notes', $cocktail->getDescription());
        $this->assertCount(1, $cocktail->getIngredients());

        // Only filled ingredients are promoted
        $promotedIngredientIds = array_map(fn ($i) => $i->ingredientId->value, $cocktail->getIngredients());
        $this->assertEqualsCanonicalizing([10], $promotedIngredientIds);

        // Draft is linked to the promoted cocktail
        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        $this->assertNotNull($workshop);
        $this->assertSame($result->id, $workshop->getPromotedCocktailId()?->value);
    }

    public function test_promote_links_parent_cocktail_as_variant(): void
    {
        $this->analysisRepository->ingredientInfos = [];

        // Seed the parent cocktail (id 1 in the in-memory repository)
        $parent = \BarAssistant\Domain\Cocktail\Cocktail::create(
            barId: new BarId(1),
            name: Name::fromString('Parent Cocktail'),
            instructions: 'Stir',
            authors: \BarAssistant\Domain\Common\Authors::createdBy(new \BarAssistant\Domain\User\UserId(7)),
            recordTimestamps: RecordTimestamps::createdNow(),
            publicStatus: \BarAssistant\Domain\Cocktail\PublicStatus::createPrivate(),
        );
        $parent = $this->cocktailRepository->save($parent);
        $parentId = $parent->getId()?->value;
        $this->assertNotNull($parentId);

        $workshopId = $this->service->createWorkshop(new SaveWorkshop(
            barId: 1,
            memberId: 5,
            name: 'Riff Draft',
            parentCocktailId: $parentId,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 45.0, units: 'ml', sort: 1),
            ],
        ));

        $result = $this->service->promoteToCocktail($workshopId, userId: 7);

        $cocktail = $this->cocktailRepository->findById(new \BarAssistant\Domain\Cocktail\CocktailId($result->id));
        $this->assertNotNull($cocktail);
        $this->assertSame($parentId, $cocktail->getVariantOf()?->value);
    }
}

final class WorkshopAnalyzerTest extends TestCase
{
    private InMemoryWorkshopAnalysisRepository $analysisRepository;
    private InMemoryCocktailMethodRepository $methodRepository;
    private InMemoryGlassRepository $glassRepository;
    private WorkshopAnalyzer $analyzer;

    protected function setUp(): void
    {
        $this->analysisRepository = new InMemoryWorkshopAnalysisRepository();
        $this->methodRepository = new InMemoryCocktailMethodRepository();
        $this->glassRepository = new InMemoryGlassRepository();
        $this->analyzer = new WorkshopAnalyzer($this->analysisRepository, $this->methodRepository, $this->glassRepository);
    }

    public function test_analyze_returns_metrics_similar_and_suggestions(): void
    {
        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Rye Whiskey', null, null, ABV::from(40.0), ['boozy']),
            30 => new WorkshopIngredientInfo(30, 'Lemon Juice', null, null, ABV::from(0.0), []),
        ];
        $this->analysisRepository->candidates = [
            new \BarAssistant\Domain\Workshop\WorkshopCandidateCocktail(
                cocktailId: new \BarAssistant\Domain\Cocktail\CocktailId(1),
                name: Name::fromString('Whiskey Sour'),
                ingredients: [
                    new \BarAssistant\Domain\Workshop\WorkshopCandidateIngredient(10, 'Rye Whiskey', 1, false, AmountWithUnits::from(45.0, Unit::from('ml'))),
                    new \BarAssistant\Domain\Workshop\WorkshopCandidateIngredient(30, 'Lemon Juice', 2, false, AmountWithUnits::from(30.0, Unit::from('ml'))),
                ],
            ),
        ];
        $this->analysisRepository->shelfIngredientIds = [30];

        $result = $this->analyzer->analyze(new AnalyzeWorkshop(
            barId: 1,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 45.0, units: 'ml', sort: 1),
            ],
        ));

        $this->assertInstanceOf(WorkshopAnalysisResult::class, $result);

        // Metrics: 45 ml, no dilution -> abv null
        $this->assertNull($result->metrics->abv);
        $this->assertSame(45.0, $result->metrics->volumeMl->toMl());
        $this->assertSame([10], $result->metrics->missingFromShelfIngredientIds);

        // Similar cocktails: draft [10] vs candidate [10, 30] -> 2/(1+2) + 0.15 bonus
        $this->assertCount(1, $result->similarCocktails);
        $this->assertEqualsWithDelta(0.8167, $result->similarCocktails[0]->score, 0.0001);
        $this->assertEqualsCanonicalizing([30], $result->similarCocktails[0]->missingFromDraft);

        // Suggestions: 30 co-occurs with weight² = 0.667
        $this->assertCount(1, $result->suggestedIngredients);
        $this->assertSame(30, $result->suggestedIngredients[0]->ingredientId);
        $this->assertTrue($result->suggestedIngredients[0]->inBarShelf);
    }

    public function test_analyze_uses_method_dilution_for_abv(): void
    {
        $method = CocktailMethod::create(
            barId: new BarId(1),
            name: Name::fromString('Stir'),
            dilution: Dilution::fromFloat(20.0),
            recordTimestamps: RecordTimestamps::createdNow(),
        );
        $this->methodRepository->save($method);

        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Gin', null, null, ABV::from(40.0), []),
        ];

        $result = $this->analyzer->analyze(new AnalyzeWorkshop(
            barId: 1,
            methodId: $method->getId()?->value,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 60.0, units: 'ml', sort: 1),
            ],
        ));

        // 60 ml @ 40% diluted by 20% -> 72 ml, abv = 24/72*100 = 33.33
        $this->assertSame(33.33, $result->metrics->abv?->toFloat());
        $this->assertSame(72.0, $result->metrics->dilutedVolumeMl->toMl());
    }

    public function test_analyze_uses_glass_volume_for_glass_fit(): void
    {
        $glass = Glass::create(
            barId: new BarId(1),
            name: Name::fromString('Rocks'),
            recordTimestamps: RecordTimestamps::createdNow(),
            volume: AmountWithUnits::from(180.0, \BarAssistant\Domain\Common\Unit::from('ml')),
        );
        $this->glassRepository->save($glass);

        $this->analysisRepository->ingredientInfos = [
            10 => new WorkshopIngredientInfo(10, 'Gin', null, null, ABV::from(40.0), []),
        ];

        $result = $this->analyzer->analyze(new AnalyzeWorkshop(
            barId: 1,
            glassId: $glass->getId()?->value,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 60.0, units: 'ml', sort: 1),
            ],
        ));

        $this->assertNotNull($result->metrics->glassFit);
        $this->assertSame(180.0, $result->metrics->glassFit->glassVolumeMl->toMl());
        $this->assertSame(33.3, $result->metrics->glassFit->fillPercentage);
        $this->assertSame('under', $result->metrics->glassFit->status);
    }

    public function test_analyze_throws_for_unknown_method(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->analyzer->analyze(new AnalyzeWorkshop(
            barId: 1,
            methodId: 999,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 60.0, units: 'ml', sort: 1),
            ],
        ));
    }

    public function test_analyze_throws_for_unknown_glass(): void
    {
        $this->expectException(EntityNotFoundException::class);

        $this->analyzer->analyze(new AnalyzeWorkshop(
            barId: 1,
            glassId: 999,
            ingredients: [
                new WorkshopIngredientInput(ingredientId: 10, amount: 60.0, units: 'ml', sort: 1),
            ],
        ));
    }

    public function test_map_ingredients_converts_inputs_to_domain_vos(): void
    {
        $ingredients = WorkshopAnalyzer::mapIngredients([
            new WorkshopIngredientInput(ingredientId: 10, amount: 45.0, units: 'ML', sort: 1, optional: true, note: 'Rittenhouse'),
            new WorkshopIngredientInput(ingredientId: null, amount: 15.0, units: 'ml', sort: 2),
        ]);

        $this->assertCount(2, $ingredients);
        $this->assertInstanceOf(WorkshopIngredient::class, $ingredients[0]);
        $this->assertSame(10, $ingredients[0]->ingredientId?->value);
        // Units are normalized to lowercase
        $this->assertSame('ml', $ingredients[0]->amountWithUnits->units->value);
        $this->assertSame('Rittenhouse', $ingredients[0]->note);
        $this->assertTrue($ingredients[0]->isOptional);
        $this->assertNull($ingredients[1]->ingredientId);
    }
}
