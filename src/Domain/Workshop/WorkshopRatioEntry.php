<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\Color;
use BarAssistant\Domain\Common\Volume;

final readonly class WorkshopRatioEntry
{
    public function __construct(
        public ?int $ingredientId,
        public string $name,
        public ?Color $color,
        public Volume $volumeMl,
        public float $percentage,
    ) {
    }
}
