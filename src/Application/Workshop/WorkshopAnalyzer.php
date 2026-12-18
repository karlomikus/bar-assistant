<?php

declare(strict_types=1);

namespace BarAssistant\Application\Workshop;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Unit;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Common\Dilution;
use BarAssistant\Domain\Cocktail\GlassId;
use BarAssistant\Domain\Cocktail\MethodId;
use BarAssistant\Domain\Common\AmountWithUnits;
use BarAssistant\Domain\Ingredient\IngredientId;
use BarAssistant\Domain\Cocktail\GlassRepository;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use BarAssistant\Domain\Workshop\WorkshopIngredient;
use BarAssistant\Application\Workshop\DTO\AnalyzeWorkshop;
use BarAssistant\Domain\Cocktail\CocktailMethodRepository;
use BarAssistant\Domain\Workshop\WorkshopSimilarityScorer;
use BarAssistant\Domain\Workshop\WorkshopSuggestionScorer;
use BarAssistant\Domain\Workshop\WorkshopMetricsCalculator;
use BarAssistant\Domain\Workshop\WorkshopAnalysisRepository;
use BarAssistant\Application\Exception\EntityNotFoundException;
use BarAssistant\Application\Workshop\DTO\WorkshopAnalysisResult;
use BarAssistant\Application\Workshop\DTO\WorkshopIngredientInput;

/**
 * Stateless on-the-fly analysis of a workshop draft: live metrics,
 * similar cocktails and co-occurrence ingredient suggestions.
 */
final readonly class WorkshopAnalyzer
{
    public function __construct(
        private WorkshopAnalysisRepository $analysisRepository,
        private CocktailMethodRepository $cocktailMethodRepository,
        private GlassRepository $glassRepository,
    ) {
    }

    public function analyze(AnalyzeWorkshop $request): WorkshopAnalysisResult
    {
        $barId = new BarId($request->barId);
        $ingredients = self::mapIngredients($request->ingredients);

        $analysisData = $this->loadAnalysisData($barId);

        $similarCocktails = WorkshopSimilarityScorer::score(
            draftIngredients: $ingredients,
            candidates: $analysisData['candidates'],
            parentIds: $analysisData['parentIds'],
            substituteMap: $analysisData['substituteMap'],
            limit: $request->similarLimit,
        );

        $suggestedIngredients = WorkshopSuggestionScorer::score(
            draftIngredients: $ingredients,
            candidates: $analysisData['candidates'],
            ingredientInfo: $analysisData['ingredientInfo'],
            parentIds: $analysisData['parentIds'],
            substituteMap: $analysisData['substituteMap'],
            shelfIngredientIds: $analysisData['shelfIngredientIds'],
            onlyBarShelf: $request->onlyBarShelfSuggestions,
            limit: $request->suggestionsLimit,
        );

        $metrics = WorkshopMetricsCalculator::calculate(
            ingredients: $ingredients,
            ingredientInfo: $analysisData['ingredientInfo'],
            dilution: $this->getDilution($request->methodId),
            glassVolumeMl: $this->getGlassVolume($request->glassId),
            region: $analysisData['region'],
            shelfIngredientIds: $analysisData['shelfIngredientIds'],
        );

        return new WorkshopAnalysisResult(
            metrics: $metrics,
            similarCocktails: $similarCocktails,
            suggestedIngredients: $suggestedIngredients,
        );
    }

    /**
     * Compute live metrics for a persisted workshop draft (used when
     * logging an immutable trial snapshot).
     *
     * @return array{abv: ABV|null, volumeMl: Volume}
     */
    public function calculateDraftMetrics(CocktailWorkshop $workshop): array
    {
        $analysisData = $this->loadAnalysisData($workshop->getBarId());

        $metrics = WorkshopMetricsCalculator::calculate(
            ingredients: $workshop->getIngredients(),
            ingredientInfo: $analysisData['ingredientInfo'],
            dilution: $this->getDilution($workshop->getMethodId()),
            glassVolumeMl: $this->getGlassVolume($workshop->getGlassId()),
            region: $analysisData['region'],
            shelfIngredientIds: $analysisData['shelfIngredientIds'],
        );

        return [
            'abv' => $metrics->abv,
            'volumeMl' => $metrics->volumeMl,
        ];
    }

    /**
     * @param WorkshopIngredientInput[] $inputs
     *
     * @return WorkshopIngredient[]
     */
    public static function mapIngredients(array $inputs): array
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

    /**
     * @return array{
     *     candidates: \BarAssistant\Domain\Workshop\WorkshopCandidateCocktail[],
     *     ingredientInfo: array<int, \BarAssistant\Domain\Workshop\WorkshopIngredientInfo>,
     *     parentIds: array<int, int|null>,
     *     substituteMap: array<int, list<int>>,
     *     shelfIngredientIds: list<int>,
     *     region: \BarAssistant\Domain\Bar\StandardDrinkRegion
     * }
     */
    private function loadAnalysisData(BarId $barId): array
    {
        return [
            'candidates' => $this->analysisRepository->findCandidateCocktails($barId),
            'ingredientInfo' => $this->analysisRepository->findIngredientInfos($barId),
            'parentIds' => $this->analysisRepository->findParentIngredientIds($barId),
            'substituteMap' => $this->analysisRepository->findSubstituteMap($barId),
            'shelfIngredientIds' => $this->analysisRepository->findBarShelfIngredientIds($barId),
            'region' => $this->analysisRepository->findStandardDrinkRegion($barId),
        ];
    }

    private function getDilution(?int $methodId): ?Dilution
    {
        if ($methodId === null) {
            return null;
        }

        $method = $this->cocktailMethodRepository->findById(new MethodId($methodId));
        if ($method === null) {
            throw new EntityNotFoundException('Cocktail method not found');
        }

        return $method->getDilution();
    }

    private function getGlassVolume(?int $glassId): ?Volume
    {
        if ($glassId === null) {
            return null;
        }

        $glass = $this->glassRepository->findById(new GlassId($glassId));
        if ($glass === null) {
            throw new EntityNotFoundException('Glass not found');
        }

        $volume = $glass->getVolume();
        if ($volume === null) {
            return null;
        }

        if ($volume->units->isConvertable()) {
            return Volume::from($volume->convertTo(Unit::from('ml'))->amountMin);
        }

        return null;
    }
}
