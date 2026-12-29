<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\DomainEventSubscriber;

use Tests\TestCase;
use Kami\Cocktail\Models\Glass;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use BarAssistant\Domain\Cocktail\Event\GlassUpdated;
use Kami\Cocktail\Infrastructure\DomainEventSubscriber\GlassUpdatedSearchReindexSubscriber;

final class GlassUpdatedSearchReindexSubscriberTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_handles_glass_updated_event_when_search_is_disabled(): void
    {
        config(['scout.driver' => null]);
        $member = $this->setupBarMembership();
        $glass = Glass::factory()->for($member->bar)->create(['name' => 'Highball']);
        $cocktail = Cocktail::factory()->for($member->bar)->for($glass)->create();

        $subscriber = new GlassUpdatedSearchReindexSubscriber();
        $subscriber->handle(new GlassUpdated(
            barId: $member->bar_id,
            glassId: $glass->id,
            volume: 180.0,
            volumeUnits: 'ml',
            volumeMax: null,
        ));

        $this->assertStringContainsString('高球杯', $cocktail->refresh()->search_terms);
    }

    public function test_it_reports_subscribed_event_name(): void
    {
        $subscriber = new GlassUpdatedSearchReindexSubscriber();

        $this->assertSame(['glassUpdated'], $subscriber->subscribedTo());
    }
}
