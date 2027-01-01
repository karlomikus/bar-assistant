<?php

declare(strict_types=1);

namespace Kami\Cocktail\Infrastructure\DomainEventSubscriber;

use Throwable;
use Kami\Cocktail\Models\Bar;
use Symfony\Component\Uid\Ulid;
use Illuminate\Support\Facades\Log;
use BarAssistant\Domain\Event\DomainEvent;
use BarAssistant\Domain\Event\EventSubscriber;
use Kami\Cocktail\Services\MeilisearchService;
use BarAssistant\Domain\Bar\Event\MemberRemoved;

final class MemberRemovedSubscriber implements EventSubscriber
{
    public function handle(DomainEvent $event): void
    {
        if (!$event instanceof MemberRemoved) {
            return;
        }

        $bar = Bar::find($event->barId->value);
        if ($bar === null) {
            return;
        }

        // A removed member knows the current invite code, generate a new one when invites are enabled
        if ($bar->invite_code !== null) {
            $bar->invite_code = (string) new Ulid();
            $bar->save();
        }

        if (config('scout.driver') !== 'meilisearch') {
            return;
        }

        // Rotate the bar's search key so that tokens held by the removed member stop working
        try {
            $meilisearch = resolve(MeilisearchService::class);
            $searchApiKey = $meilisearch->rotateBarSearchAPIKey($bar->id);
            $bar->updateSearchToken($searchApiKey->getUid(), $searchApiKey->getKey());
        } catch (Throwable $e) {
            Log::error('Unable to rotate search token for bar ' . $bar->id . ': ' . $e->getMessage());
        }
    }

    public function subscribedTo(): array
    {
        return ['memberRemoved'];
    }
}
