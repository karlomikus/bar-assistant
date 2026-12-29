<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar;

use Brick\Money\Currency;
use BarAssistant\Domain\Common\Unit;

final readonly class BarSettings
{
    private function __construct(
        public bool $isInviteCodeEnabled = false,
        public ?Unit $defaultUnits = null,
        public ?Currency $defaultCurrency = null,
        public StandardDrinkRegion $standardDrinkRegion = StandardDrinkRegion::Uk,
        public bool $academyEnabled = true,
    ) {
    }

    public static function createDefault(): self
    {
        return new self();
    }

    public static function create(
        bool $isInviteCodeEnabled,
        ?Unit $defaultUnits,
        ?Currency $defaultCurrency,
        ?StandardDrinkRegion $standardDrinkRegion = null,
        bool $academyEnabled = true,
    ): self {
        return new self(
            isInviteCodeEnabled: $isInviteCodeEnabled,
            defaultUnits: $defaultUnits,
            defaultCurrency: $defaultCurrency,
            standardDrinkRegion: $standardDrinkRegion ?? StandardDrinkRegion::default(),
            academyEnabled: $academyEnabled,
        );
    }
}
