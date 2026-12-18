<?php

declare(strict_types=1);

namespace Tests\Infrastructure;

use BarAssistant\Application\Common\TransactionManager;

final class InMemoryTransactionManager implements TransactionManager
{
    public int $transactionsStarted = 0;

    #[\Override]
    public function transaction(callable $callback): mixed
    {
        $this->transactionsStarted++;

        return $callback();
    }
}
