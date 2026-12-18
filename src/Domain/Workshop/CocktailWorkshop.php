<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Identity;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Common\Name;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Cocktail\CocktailId;
use BarAssistant\Domain\Common\RecordTimestamps;
use BarAssistant\Domain\Exception\DomainException;

final class CocktailWorkshop implements Identity
{
    private ?WorkshopId $id = null;

    /** @var WorkshopIngredient[] */
    private array $ingredients = [];

    /** @var WorkshopIteration[] */
    private array $iterations = [];

    /**
     * @param WorkshopIngredient[] $ingredients
     * @param WorkshopIteration[] $iterations
     */
    private function __construct(
        private readonly BarId $barId,
        private readonly MemberId $memberId,
        private Name $name,
        private ?string $notes,
        private ?int $methodId,
        private ?int $glassId,
        private ?CocktailId $parentCocktailId,
        private ?CocktailId $promotedCocktailId,
        private ?string $templateKey,
        private RecordTimestamps $recordTimestamps,
        array $ingredients = [],
        array $iterations = [],
    ) {
        foreach ($ingredients as $ingredient) {
            $this->addIngredient($ingredient);
        }

        foreach ($iterations as $iteration) {
            $this->addIteration($iteration);
        }
    }

    /**
     * @param WorkshopIngredient[] $ingredients
     */
    public static function create(
        BarId $barId,
        MemberId $memberId,
        Name $name,
        ?string $notes = null,
        ?int $methodId = null,
        ?int $glassId = null,
        ?CocktailId $parentCocktailId = null,
        ?string $templateKey = null,
        array $ingredients = [],
    ): self {
        return new self(
            barId: $barId,
            memberId: $memberId,
            name: $name,
            notes: $notes,
            methodId: $methodId,
            glassId: $glassId,
            parentCocktailId: $parentCocktailId,
            promotedCocktailId: null,
            templateKey: $templateKey,
            recordTimestamps: RecordTimestamps::createdNow(),
            ingredients: $ingredients,
        );
    }

    /**
     * Rehydrate a persisted aggregate.
     *
     * @param WorkshopIngredient[] $ingredients
     * @param WorkshopIteration[] $iterations
     */
    public static function rehydrate(
        int $id,
        BarId $barId,
        MemberId $memberId,
        Name $name,
        ?string $notes,
        ?int $methodId,
        ?int $glassId,
        ?CocktailId $parentCocktailId,
        ?CocktailId $promotedCocktailId,
        ?string $templateKey,
        RecordTimestamps $recordTimestamps,
        array $ingredients = [],
        array $iterations = [],
    ): self {
        $workshop = new self(
            barId: $barId,
            memberId: $memberId,
            name: $name,
            notes: $notes,
            methodId: $methodId,
            glassId: $glassId,
            parentCocktailId: $parentCocktailId,
            promotedCocktailId: $promotedCocktailId,
            templateKey: $templateKey,
            recordTimestamps: $recordTimestamps,
            ingredients: $ingredients,
            iterations: $iterations,
        );

        $workshop->setId(new WorkshopId($id));

        return $workshop;
    }

    #[\Override]
    public function getId(): ?WorkshopId
    {
        return $this->id;
    }

    #[\Override]
    public function isTransient(): bool
    {
        return $this->id === null;
    }

    public function setId(WorkshopId $id): self
    {
        if ($this->isTransient() === false) {
            throw new DomainException('Cannot change the ID of an existing cocktail workshop');
        }

        $this->id = $id;

        return $this;
    }

    public function getBarId(): BarId
    {
        return $this->barId;
    }

    public function getMemberId(): MemberId
    {
        return $this->memberId;
    }

    public function getName(): Name
    {
        return $this->name;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function getMethodId(): ?int
    {
        return $this->methodId;
    }

    public function getGlassId(): ?int
    {
        return $this->glassId;
    }

    public function getParentCocktailId(): ?CocktailId
    {
        return $this->parentCocktailId;
    }

    public function getPromotedCocktailId(): ?CocktailId
    {
        return $this->promotedCocktailId;
    }

    public function getTemplateKey(): ?string
    {
        return $this->templateKey;
    }

    public function getRecordTimestamps(): RecordTimestamps
    {
        return $this->recordTimestamps;
    }

    /**
     * @return WorkshopIngredient[]
     */
    public function getIngredients(): array
    {
        return $this->ingredients;
    }

    /**
     * @return WorkshopIteration[]
     */
    public function getIterations(): array
    {
        return $this->iterations;
    }

    public function updateDetails(
        Name $name,
        ?string $notes,
        ?int $methodId,
        ?int $glassId,
        ?CocktailId $parentCocktailId,
        ?string $templateKey,
    ): self {
        $this->name = $name;
        $this->notes = $notes;
        $this->methodId = $methodId;
        $this->glassId = $glassId;
        $this->parentCocktailId = $parentCocktailId;
        $this->templateKey = $templateKey;
        $this->recordTimestamps = $this->recordTimestamps->updatedNow();

        return $this;
    }

    /**
     * @param WorkshopIngredient[] $ingredients
     */
    public function setIngredients(array $ingredients): self
    {
        $this->ingredients = [];

        foreach ($ingredients as $ingredient) {
            $this->addIngredient($ingredient);
        }

        $this->recordTimestamps = $this->recordTimestamps->updatedNow();

        return $this;
    }

    public function linkPromotedCocktail(CocktailId $cocktailId): self
    {
        $this->promotedCocktailId = $cocktailId;
        $this->recordTimestamps = $this->recordTimestamps->updatedNow();

        return $this;
    }

    public function addIteration(WorkshopIteration $iteration): self
    {
        foreach ($this->iterations as $existing) {
            if ($existing->version === $iteration->version) {
                throw new DomainException(sprintf('Iteration version %d already exists in this workshop', $iteration->version));
            }
        }

        $this->iterations[] = $iteration;
        usort($this->iterations, fn (WorkshopIteration $a, WorkshopIteration $b) => $a->version <=> $b->version);

        return $this;
    }

    public function nextIterationVersion(): int
    {
        $maxVersion = 0;
        foreach ($this->iterations as $iteration) {
            $maxVersion = max($maxVersion, $iteration->version);
        }

        return $maxVersion + 1;
    }

    public function updateIteration(int $version, ?string $tastingNotes, ?float $rating): self
    {
        foreach ($this->iterations as $index => $iteration) {
            if ($iteration->version !== $version) {
                continue;
            }

            $this->iterations[$index] = $iteration->withTastingNotes($tastingNotes, $rating);
            $this->recordTimestamps = $this->recordTimestamps->updatedNow();

            return $this;
        }

        throw new DomainException(sprintf('Iteration version %d not found in this workshop', $version));
    }

    public function removeIteration(int $version): self
    {
        foreach ($this->iterations as $index => $iteration) {
            if ($iteration->version !== $version) {
                continue;
            }

            unset($this->iterations[$index]);
            $this->iterations = array_values($this->iterations);

            return $this;
        }

        throw new DomainException(sprintf('Iteration version %d not found in this workshop', $version));
    }

    public function findIteration(int $version): ?WorkshopIteration
    {
        foreach ($this->iterations as $iteration) {
            if ($iteration->version === $version) {
                return $iteration;
            }
        }

        return null;
    }

    /**
     * IDs of ingredients that are actually filled in (unfilled template
     * slots have a null ingredient ID).
     *
     * @return list<int>
     */
    public function getFilledIngredientIds(): array
    {
        $ids = [];
        foreach ($this->ingredients as $ingredient) {
            if ($ingredient->ingredientId !== null) {
                $ids[] = $ingredient->ingredientId->value;
            }
        }

        return $ids;
    }

    private function addIngredient(WorkshopIngredient $ingredient): void
    {
        $this->ingredients[] = $ingredient;
    }
}
