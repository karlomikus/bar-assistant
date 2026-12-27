<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\BarMembership;
use Kami\Cocktail\Models\Enums\UserRoleEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;

final class MemberOwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_owner_keeps_admin_access_until_transfer(): void
    {
        $owner = $this->setupBarMembership();
        $manager = BarMembership::factory()->for($owner->bar)->create(['user_role_id' => UserRoleEnum::Admin->value]);
        $this->withHeader('Bar-Assistant-Bar-Id', (string) $owner->bar_id);
        $url = '/api/members/' . $owner->user_id;
        $demote = ['role_id' => UserRoleEnum::Guest->value];

        foreach ([$manager, $owner] as $actingMember) {
            $this->actingAs($actingMember->user);
            $this->putJson($url, $demote)->assertForbidden();
            $this->deleteJson($url)->assertForbidden();
        }
        $this->assertDatabaseHas('bar_memberships', ['id' => $owner->id, 'user_role_id' => UserRoleEnum::Admin->value]);

        $this->postJson('/api/bars/' . $owner->bar_id . '/transfer', ['user_id' => $manager->user_id])->assertNoContent();
        $this->actingAs($manager->user);
        $this->putJson($url, $demote)->assertNoContent();
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseMissing('bar_memberships', ['id' => $owner->id]);
        $this->assertDatabaseHas('users', ['id' => $owner->user_id]);
        $this->deleteJson('/api/members/' . $manager->user_id)->assertForbidden();
    }
}
