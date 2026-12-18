<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\Bar\MemberId;

interface CocktailWorkshopRepository
{
    /**
     * Find a workshop draft by its ID.
     */
    public function findById(WorkshopId $id): ?CocktailWorkshop;

    /**
     * Find all workshop drafts owned by a bar member, newest first.
     *
     * @return CocktailWorkshop[]
     */
    public function findManyByMembership(BarId $barId, MemberId $memberId): array;

    /**
     * Save a workshop draft (insert or update).
     */
    public function save(CocktailWorkshop $workshop): CocktailWorkshop;

    /**
     * Delete a workshop draft and all its iterations.
     */
    public function delete(WorkshopId $id): void;
}
