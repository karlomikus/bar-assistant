<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Common;

use Stringable;
use BarAssistant\Domain\Exception\DomainException;

/**
 * Represents a non-negative volume measured in milliliters.
 */
final readonly class Volume implements Stringable
{
    private function __construct(private float $milliliters)
    {
        if ($milliliters < 0.0) {
            throw new DomainException('Volume cannot be negative');
        }
    }

    public static function from(float $milliliters): self
    {
        return new self($milliliters);
    }

    public static function fromMl(float $milliliters): self
    {
        return self::from($milliliters);
    }

    public static function zero(): self
    {
        return new self(0.0);
    }

    public function toFloat(): float
    {
        return $this->milliliters;
    }

    public function toMl(): float
    {
        return $this->milliliters;
    }

    public function add(self $other): self
    {
        return new self($this->milliliters + $other->milliliters);
    }

    public function subtract(self $other): self
    {
        return new self($this->milliliters - $other->milliliters);
    }

    public function multiply(float $factor): self
    {
        if ($factor < 0.0) {
            throw new DomainException('Volume factor cannot be negative');
        }

        return new self($this->milliliters * $factor);
    }

    public function equals(self $other): bool
    {
        return $this->milliliters === $other->milliliters;
    }

    public function __toString(): string
    {
        return sprintf('%s ml', $this->milliliters);
    }
}
