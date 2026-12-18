<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Bar\MemberId;
use BarAssistant\Domain\Workshop\WorkshopId;
use BarAssistant\Domain\Workshop\CocktailWorkshop;
use BarAssistant\Domain\Workshop\CocktailWorkshopRepository;

final class InMemoryCocktailWorkshopRepository implements CocktailWorkshopRepository
{
    private int $nextId;

    /**
     * @param array<int, CocktailWorkshop> $items
     */
    public function __construct(private array $items = [])
    {
        $this->nextId = $items === [] ? 1 : (max(array_keys($items)) + 1);
    }

    #[\Override]
    public function findById(WorkshopId $id): ?CocktailWorkshop
    {
        return $this->items[$id->value] ?? null;
    }

    #[\Override]
    public function findManyByMembership(BarId $barId, MemberId $memberId): array
    {
        return array_values(array_filter(
            $this->items,
            fn (CocktailWorkshop $workshop) => $workshop->getBarId()->equals($barId)
                && $workshop->getMemberId()->equals($memberId),
        ));
    }

    #[\Override]
    public function save(CocktailWorkshop $workshop): CocktailWorkshop
    {
        if ($workshop->isTransient()) {
            $workshop->setId(new WorkshopId($this->nextId++));
        }

        /** @var WorkshopId $id */
        $id = $workshop->getId();
        $this->items[$id->value] = $workshop;

        return $workshop;
    }

    #[\Override]
    public function delete(WorkshopId $id): void
    {
        unset($this->items[$id->value]);
    }

    /**
     * @return array<int, CocktailWorkshop>
     */
    public function all(): array
    {
        return $this->items;
    }
}
