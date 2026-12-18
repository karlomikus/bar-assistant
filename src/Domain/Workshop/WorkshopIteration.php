<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\ABV;
use BarAssistant\Domain\Common\Volume;
use BarAssistant\Domain\Common\RecordTimestamps;

final readonly class WorkshopIteration
{
    /**
     * @param list<WorkshopSnapshotIngredient> $ingredientsSnapshot
     */
    private function __construct(
        public int $version,
        public ?int $methodId,
        public ?int $glassId,
        public ?ABV $abv,
        public ?Volume $volumeMl,
        public ?float $rating,
        public ?string $tastingNotes,
        public array $ingredientsSnapshot,
        public RecordTimestamps $recordTimestamps,
    ) {
    }

    /**
     * @param list<WorkshopSnapshotIngredient> $ingredientsSnapshot
     */
    public static function create(
        int $version,
        array $ingredientsSnapshot,
        ?int $methodId = null,
        ?int $glassId = null,
        ?ABV $abv = null,
        ?Volume $volumeMl = null,
        ?float $rating = null,
        ?string $tastingNotes = null,
        ?RecordTimestamps $recordTimestamps = null,
    ): self {
        if ($version < 1) {
            throw new \InvalidArgumentException('Iteration version must be a positive integer');
        }

        if ($rating !== null && ($rating < 0.5 || $rating > 5.0)) {
            throw new \InvalidArgumentException('Iteration rating must be between 0.5 and 5.0');
        }

        return new self(
            version: $version,
            methodId: $methodId,
            glassId: $glassId,
            abv: $abv,
            volumeMl: $volumeMl,
            rating: $rating,
            tastingNotes: $tastingNotes,
            ingredientsSnapshot: $ingredientsSnapshot,
            recordTimestamps: $recordTimestamps ?? RecordTimestamps::createdNow(),
        );
    }

    public function withTastingNotes(?string $tastingNotes, ?float $rating): self
    {
        return new self(
            version: $this->version,
            methodId: $this->methodId,
            glassId: $this->glassId,
            abv: $this->abv,
            volumeMl: $this->volumeMl,
            rating: $rating ?? $this->rating,
            tastingNotes: $tastingNotes ?? $this->tastingNotes,
            ingredientsSnapshot: $this->ingredientsSnapshot,
            recordTimestamps: $this->recordTimestamps->updatedNow(),
        );
    }
}
