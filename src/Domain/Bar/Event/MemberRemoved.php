<?php

declare(strict_types=1);

namespace BarAssistant\Domain\Bar\Event;

use DateTimeImmutable;
use BarAssistant\Domain\Bar\BarId;
use BarAssistant\Domain\User\UserId;
use BarAssistant\Domain\Event\DomainEvent;
use BarAssistant\Domain\Event\DomainEventName;

#[DomainEventName('memberRemoved')]
final readonly class MemberRemoved implements DomainEvent
{
    public function __construct(
        public BarId $barId,
        public UserId $userId,
    ) {
    }

    public function isPropagationStopped(): bool
    {
        return false;
    }

    public function occurredOn(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
}
