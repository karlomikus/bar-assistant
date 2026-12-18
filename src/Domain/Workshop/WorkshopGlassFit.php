<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Workshop;

use BarAssistant\Domain\Common\Volume;

final readonly class WorkshopGlassFit
{
    public function __construct(
        public Volume $glassVolumeMl,
        public Volume $dilutedVolumeMl,
        public float $fillPercentage,
        public string $status,
    ) {
    }
}
