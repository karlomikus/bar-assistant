<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Cocktail\MethodId;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Workshop\WorkshopId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use BarAssistant\Domain\Workshop\WorkshopIteration;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Application\Cocktail\CocktailService;
use BarAssistant\Application\Common\TransactionManager;
use BarAssistant\Application\Workshop\DTO\SaveWorkshop;
use BarAssistant\Application\Cocktail\DTO\CocktailResult;
use BarAssistant\Application\Cocktail\DTO\CreateCocktail;
use BarAssistant\Domain\Cocktail\CocktailMethodRepository;
use BarAssistant\Domain\Workshop\CocktailWorkshopRepository;
use BarAssistant\Domain\Workshop\WorkshopAnalysisRepository;
use BarAssistant\Domain\Workshop\WorkshopSnapshotIngredient;
use BarAssistant\Application\Exception\EntityNotFoundException;
use BarAssistant\Application\Workshop\DTO\WorkshopIngredientInput;
use BarAssistant\Application\Cocktail\DTO\CocktailIngredient as CocktailIngredientDTO;

/**
 * Application service for workshop draft persistence, the trial
 * (iteration) log and the promote-to-cocktail flow.
 */
final readonly class WorkshopService
{
    public function __construct(
        private CocktailWorkshopRepository $workshopRepository,
        private TransactionManager $transactionManager,
        private CocktailService $cocktailService,
        private WorkshopAnalysisRepository $analysisRepository,
        private CocktailMethodRepository $cocktailMethodRepository,
        private WorkshopAnalyzer $analyzer,
    ) {
    }

    public function createWorkshop(SaveWorkshop $request): int
    {
        $workshop = CocktailWorkshop::create(
            barId: new BarId($request->barId),
            memberId: new MemberId($request->memberId),
            name: Name::fromString($request->name),
            notes: $request->notes,
            methodId: $request->methodId,
            glassId: $request->glassId,
            parentCocktailId: $request->parentCocktailId !== null ? new CocktailId($request->parentCocktailId) : null,
            templateKey: $request->templateKey,
            ingredients: $this->mapIngredients($request->ingredients),
        );

        $workshop = $this->workshopRepository->save($workshop);

        $id = $workshop->getId();
        if ($id === null) {
            throw new \LogicException('Workshop repository did not assign an ID');
        }

        return $id->value;
    }

    public function updateWorkshop(int $workshopId, SaveWorkshop $request): void
    {
        $workshop = $this->findWorkshop($workshopId);

        $workshop->updateDetails(
            name: Name::fromString($request->name),
            notes: $request->notes,
            methodId: $request->methodId,
            glassId: $request->glassId,
            parentCocktailId: $request->parentCocktailId !== null ? new CocktailId($request->parentCocktailId) : null,
            templateKey: $request->templateKey,
        );

        $workshop->setIngredients($this->mapIngredients($request->ingredients));

        $this->workshopRepository->save($workshop);
    }

    public function deleteWorkshop(int $workshopId): void
    {
        $this->workshopRepository->delete(new WorkshopId($workshopId));
    }

    /**
     * Log an immutable snapshot of the current draft spec as a new
     * trial version. The snapshot is built from the persisted draft
     * state, so concurrent edits between request and snapshot are
     * impossible.
     */
    public function logIteration(int $workshopId, ?string $tastingNotes, ?float $rating): int
    {
        $workshop = $this->findWorkshop($workshopId);

        $metrics = $this->analyzer->calculateDraftMetrics($workshop);

        $ingredientInfos = $this->analysisRepository->findIngredientInfos($workshop->getBarId());
        $snapshot = array_values(array_map(
            fn (WorkshopIngredient $ingredient): WorkshopSnapshotIngredient => WorkshopSnapshotIngredient::fromDraftIngredient(
                $ingredient,
                $ingredient->ingredientId !== null ? ($ingredientInfos[$ingredient->ingredientId->value] ?? null) : null,
            ),
            $workshop->getIngredients(),
        ));

        $iteration = WorkshopIteration::create(
            version: $workshop->nextIterationVersion(),
            ingredientsSnapshot: $snapshot,
            methodId: $workshop->getMethodId(),
            glassId: $workshop->getGlassId(),
            abv: $metrics['abv'],
            volumeMl: $metrics['volumeMl'],
            rating: $rating,
            tastingNotes: $tastingNotes,
        );

        $workshop->addIteration($iteration);
        $this->workshopRepository->save($workshop);

        return $iteration->version;
    }

    public function updateIteration(int $workshopId, int $version, ?string $tastingNotes, ?float $rating): void
    {
        $workshop = $this->findWorkshop($workshopId);
        $workshop->updateIteration($version, $tastingNotes, $rating);
        $this->workshopRepository->save($workshop);
    }

    public function deleteIteration(int $workshopId, int $version): void
    {
        $workshop = $this->findWorkshop($workshopId);
        $workshop->removeIteration($version);
        $this->workshopRepository->save($workshop);
    }

    /**
     * Promote a workshop draft to a real cocktail and link it back to
     * the draft.
     */
    public function promoteToCocktail(int $workshopId, int $userId): CocktailResult
    {
        $workshop = $this->findWorkshop($workshopId);

        if ($workshop->isTransient()) {
            throw new EntityNotFoundException('Workshop not found');
        }

        $ingredients = [];
        foreach ($workshop->getIngredients() as $ingredient) {
            if ($ingredient->ingredientId === null) {
                continue;
            }

            $ingredients[] = new CocktailIngredientDTO(
                ingredientId: $ingredient->ingredientId->value,
                strength: $this->getIngredientStrength($workshop->getBarId(), $ingredient->ingredientId->value),
                amount: $ingredient->amountWithUnits->amountMin,
                units: $ingredient->amountWithUnits->units->value,
                sort: $ingredient->sortIndex,
                isOptional: $ingredient->isOptional,
                isSpecified: true,
                substitutes: [],
                amountMax: null,
                note: $ingredient->note,
            );
        }

        $cocktailResult = $this->transactionManager->transaction(function () use ($workshop, $ingredients, $userId): CocktailResult {
            $result = $this->cocktailService->createCocktail(new CreateCocktail(
                barId: $workshop->getBarId()->value,
                name: $workshop->getName()->toString(),
                instructions: $this->getStarterInstructions($workshop),
                userId: $userId,
                dilution: $this->getMethodDilutionPercentage($workshop->getMethodId()),
                description: $workshop->getNotes(),
                source: null,
                garnish: null,
                glassId: $workshop->getGlassId(),
                methodId: $workshop->getMethodId(),
                tags: ['workshop'],
                ingredients: $ingredients,
                images: [],
                utensils: [],
                parentCocktailId: $workshop->getParentCocktailId()?->value,
                year: null,
            ));

            $workshop->linkPromotedCocktail(new CocktailId($result->id));
            $this->workshopRepository->save($workshop);

            return $result;
        });

        return $cocktailResult;
    }

    /**
     * @param WorkshopIngredientInput[] $inputs
     *
     * @return WorkshopIngredient[]
     */
    private function mapIngredients(array $inputs): array
    {
        $ingredients = [];
        foreach ($inputs as $input) {
            $ingredients[] = WorkshopIngredient::create(
                ingredientId: $input->ingredientId !== null ? new IngredientId($input->ingredientId) : null,
                amountWithUnits: AmountWithUnits::from($input->amount, Unit::from($input->units)),
                sortIndex: $input->sort,
                isOptional: $input->optional,
                note: $input->note,
            );
        }

        return $ingredients;
    }

    private function getIngredientStrength(BarId $barId, int $ingredientId): float
    {
        $infos = $this->analysisRepository->findIngredientInfos($barId);
        $info = $infos[$ingredientId] ?? null;

        return $info?->abv->toFloat() ?? 0.0;
    }

    private function getMethodDilutionPercentage(?int $methodId): float
    {
        if ($methodId === null) {
            return 0.0;
        }

        $method = $this->cocktailMethodRepository->findById(new MethodId($methodId));

        return $method?->getDilution()->toFloat() ?? 0.0;
    }

    private function getStarterInstructions(CocktailWorkshop $workshop): string
    {
        $ingredientLines = [];
        foreach ($workshop->getIngredients() as $ingredient) {
            if ($ingredient->ingredientId === null) {
                continue;
            }

            $amountValue = $ingredient->amountWithUnits->amountMin;
            $amount = fmod($amountValue, 1.0) === 0.0 ? (string) (int) $amountValue : (string) round($amountValue, 2);
            $ingredientLines[] = sprintf('%s %s', $amount, $ingredient->amountWithUnits->units->value);
        }

        $methodLine = $workshop->getMethodId() !== null ? 'Combine, then prepare using the selected method.' : 'Combine all ingredients.';

        return sprintf("%s\n%s", implode("\n", $ingredientLines), $methodLine);
    }

    private function findWorkshop(int $workshopId): CocktailWorkshop
    {
        $workshop = $this->workshopRepository->findById(new WorkshopId($workshopId));
        if ($workshop === null) {
            throw new EntityNotFoundException('Workshop not found');
        }

        return $workshop;
    }
}
