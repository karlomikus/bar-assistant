<?php

declare(strict_types=1);

namespace Tests\Feature\Http;

use Tests\TestCase;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\User;
use Kami\Cocktail\Jobs\SetupBar;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Config;
use Kami\Cocktail\Models\Enums\UserRoleEnum;
use Illuminate\Testing\Fluent\AssertableJson;
use Illuminate\Foundation\Testing\RefreshDatabase;

class BarControllerTest extends TestCase
{
    use RefreshDatabase;

    public function setUp(): void
    {
        parent::setUp();

        $currentUser = User::factory()->create();
        $this->actingAs($currentUser);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $bar1 = Bar::factory()->create();
        $bar2 = Bar::factory()->create();
        $userBar = Bar::factory()->create([
            'created_user_id' => $currentUser->id
        ]);

        $user1->joinBarAs($bar1);
        $user2->joinBarAs($bar2);
        $currentUser->joinBarAs($userBar, UserRoleEnum::Admin);

        Queue::fake();
    }

    public function test_show_user_bars(): void
    {
        $response = $this->getJson('/api/bars');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_show_my_bar(): void
    {
        $response = $this->getJson('/api/bars/3');

        $response->assertOk();
    }

    public function test_dont_show_other_bar(): void
    {
        $response = $this->getJson('/api/bars/1');

        $response->assertForbidden();
    }

    public function test_create_bar(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name'
        ]);

        $response->assertCreated();
        $response->assertHeader('Location');
        Queue::assertPushed(SetupBar::class);
    }

    public function test_create_empty_bar_with_explicit_null_catalog(): void
    {
        $this->postJson('/api/bars', ['name' => '本地空酒吧', 'options' => null])->assertCreated();
        Queue::assertPushed(SetupBar::class);
    }

    public function test_create_bar_with_slug(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'slug' => 'my-custom sluggerino'
        ]);

        $response->assertCreated();
        $response->assertHeader('Location');
        Queue::assertPushed(SetupBar::class);

        $bar = Bar::orderByDesc('id')->first();
        $this->assertSame('my-custom-sluggerino', $bar->slug);
    }

    public function test_create_bar_with_duplicate_slug_rejected(): void
    {
        Bar::factory()->create(['slug' => 'taken-slug']);

        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'slug' => 'Taken Slug',
        ]);

        $response->assertStatus(422);
    }

    public function test_transfer_my_bar_ownership(): void
    {
        $newOwner = User::factory()->create();

        $response = $this->postJson('/api/bars/3/transfer', [
            'user_id' => $newOwner->id,
        ]);

        $response->assertSuccessful();

        $bar = Bar::find(3);
        $this->assertSame($newOwner->id, $bar->created_user_id);
    }

    public function test_transfer_other_bar_ownership(): void
    {
        $newOwner = User::factory()->create();

        $response = $this->postJson('/api/bars/1/transfer', [
            'user_id' => $newOwner->id,
        ]);

        $response->assertForbidden();

        $bar = Bar::find(1);
        $this->assertNotSame($newOwner->id, $bar->created_user_id);
    }

    public function test_update_bar(): void
    {
        $response = $this->putJson('/api/bars/3', [
            'name' => 'Updated bar',
            'description' => 'description text',
            'default_units' => 'oz',
        ]);

        $response->assertNoContent();
    }

    public function test_update_bar_slug(): void
    {
        $response = $this->putJson('/api/bars/3', [
            'name' => 'Updated bar',
            'slug' => 'my-new-slug',
        ]);

        $response->assertNoContent();

        $bar = Bar::find(3);
        $this->assertSame('my-new-slug', $bar->slug);
    }

    public function test_update_bar_keeps_slug_when_not_provided(): void
    {
        Bar::where('id', 3)->update(['slug' => 'original-slug']);

        $response = $this->putJson('/api/bars/3', [
            'name' => 'Updated bar',
        ]);

        $response->assertNoContent();

        $bar = Bar::find(3);
        $this->assertSame('original-slug', $bar->slug);
    }

    public function test_academy_is_enabled_by_default_and_can_be_disabled_at_creation(): void
    {
        $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', true);
        $this->postJson('/api/bars', ['name' => 'Default'])->assertCreated();
        $this->postJson('/api/bars', ['name' => 'Without Academy', 'academy_enabled' => false])->assertCreated();

        $bars = $this->getJson('/api/bars')->assertOk()->collect('data')->keyBy('name');
        $this->assertTrue($bars['Default']['settings']['academy_enabled']);
        $this->assertFalse($bars['Without Academy']['settings']['academy_enabled']);
    }

    public function test_academy_setting_persists_per_bar_and_preserves_other_settings(): void
    {
        $bar = Bar::findOrFail(3);
        $bar->settings = ['standard_drink_region' => 'us', 'default_units' => 'oz'];
        $bar->invite_code = (string) \Illuminate\Support\Str::ulid();
        $bar->save();
        $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', true);

        $data = ['name' => $bar->name, 'enable_invites' => true];
        $this->putJson('/api/bars/3', $data + ['academy_enabled' => false])->assertNoContent();
        $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', false);
        $this->putJson('/api/bars/3', $data)->assertNoContent();
        $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', false)
            ->assertJsonPath('data.settings.standard_drink_region', 'us')
            ->assertJsonPath('data.settings.default_units', 'oz')
            ->assertJsonPath('data.invite_code', $bar->invite_code);

        $this->putJson('/api/bars/3', $data + ['academy_enabled' => true])->assertNoContent();
        $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', true);
    }

    public function test_only_editors_of_this_bar_can_change_its_academy_setting(): void
    {
        $bar = Bar::findOrFail(3);
        $payload = ['name' => $bar->name, 'academy_enabled' => false];
        $this->putJson('/api/bars/1', $payload)->assertForbidden();
        foreach ([UserRoleEnum::Guest, UserRoleEnum::General] as $role) {
            $user = User::factory()->create();
            $user->joinBarAs($bar, $role);
            $this->actingAs($user)->putJson('/api/bars/3', $payload)->assertForbidden();
            $this->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', true);
        }

        $admin = User::factory()->create();
        $admin->joinBarAs($bar, UserRoleEnum::Admin);
        $this->actingAs($admin)->putJson('/api/bars/3', $payload)->assertNoContent();
        $this->actingAs($user)->getJson('/api/bars/3')->assertOk()->assertJsonPath('data.settings.academy_enabled', false);
    }

    public function test_reject_invalid_academy_setting(): void
    {
        $this->postJson('/api/bars', ['name' => 'Test', 'academy_enabled' => 'maybe'])
            ->assertUnprocessable()->assertJsonValidationErrors('academy_enabled');
        $this->putJson('/api/bars/3', ['name' => 'Test', 'academy_enabled' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('academy_enabled');
    }

    public function test_create_bar_with_standard_drink_region(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'standard_drink_region' => 'us',
        ]);

        $response->assertCreated();

        $bar = Bar::orderByDesc('id')->first();
        $this->assertSame('us', $bar->settings['standard_drink_region']);
    }

    public function test_create_bar_with_invalid_standard_drink_region_rejected(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'standard_drink_region' => 'fr',
        ]);

        $response->assertUnprocessable();
    }

    public function test_bar_details_default_standard_drink_region(): void
    {
        $response = $this->getJson('/api/bars/3');

        $response->assertOk();
        $response->assertJsonPath('data.settings.standard_drink_region', 'uk');
    }

    public function test_bar_details_report_stored_standard_drink_region(): void
    {
        $bar = Bar::find(3);
        $bar->settings = ['standard_drink_region' => 'us'];
        $bar->save();

        $response = $this->getJson('/api/bars/3');

        $response->assertOk();
        $response->assertJsonPath('data.settings.standard_drink_region', 'us');
    }

    public function test_bar_delete(): void
    {
        $response = $this->deleteJson('/api/bars/3');

        $response->assertNoContent();
    }

    public function test_join_bar_with_invite_code(): void
    {
        $bar = Bar::factory()->create(['invite_code' => '01H8S3VH2HTEB3D893AW8NTBBC']);

        $response = $this->postJson('/api/bars/join', [
            'invite_code' => '01H8S3VH2HTEB3D893AW8NTBBC'
        ]);

        $response->assertNoContent();
        $this->assertSame(1, $bar->memberships()->count());
    }

    public function test_cannot_join_bar_with_null_invite_code(): void
    {
        $bar = Bar::factory()->create(['invite_code' => null]);

        $response = $this->postJson('/api/bars/join', [
            'invite_code' => null
        ]);

        $response->assertJsonValidationErrors(['invite_code']);
        $this->assertSame(0, $bar->memberships()->count());
    }

    public function test_cannot_join_bar_without_invite_code(): void
    {
        $bar = Bar::factory()->create(['invite_code' => null]);

        $response = $this->postJson('/api/bars/join', []);

        $response->assertJsonValidationErrors(['invite_code']);
        $this->assertSame(0, $bar->memberships()->count());
    }

    public function test_limits_bar_count_for_unsubscribed_users(): void
    {
        Config::set('bar-assistant.enable_billing', true);

        $user = User::factory()->create();
        $this->actingAs($user);

        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name'
        ]);

        $response->assertCreated();

        $user->refresh();

        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name'
        ]);

        $response->assertForbidden();

        Queue::assertPushed(SetupBar::class, 1);
    }

    public function test_not_found_resources(): void
    {
        $this->getJson('/api/bars/999')->assertNotFound();
        $this->putJson('/api/bars/999', ['name' => 'Test'])->assertNotFound();
        $this->deleteJson('/api/bars/999')->assertNotFound();
        $this->postJson('/api/bars/999/transfer', ['user_id' => 1])->assertNotFound();
    }

    public function test_invalid_input_unprocessable(): void
    {
        $bar = Bar::factory()->create();
        $this->postJson('/api/bars', [])->assertUnprocessable();
        $this->putJson('/api/bars/' . $bar->id, ['name' => ''])->assertUnprocessable();
    }

    public function test_create_bar_with_invalid_currency_rejected(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'default_currency' => '£',
        ]);

        $response->assertUnprocessable();
        Queue::assertNotPushed(SetupBar::class);
    }

    public function test_create_bar_with_valid_currency(): void
    {
        $response = $this->postJson('/api/bars', [
            'name' => 'Test bar name',
            'default_currency' => 'USD',
        ]);

        $response->assertCreated();
        $response->assertHeader('Location');
        Queue::assertPushed(SetupBar::class);
    }

    public function test_list_bar_members_minimal_returns_only_id_and_name(): void
    {
        $owner = User::factory()->create(['name' => 'Zeta Owner']);
        $bar = Bar::factory()->create(['created_user_id' => $owner->id]);
        $owner->joinBarAs($bar, UserRoleEnum::Admin);

        // Non-admin member requesting the list
        $member = User::factory()->create(['name' => 'Alpha Member']);
        $member->joinBarAs($bar, UserRoleEnum::General);

        // Another member
        $member2 = User::factory()->create(['name' => 'Beta Member']);
        $member2->joinBarAs($bar, UserRoleEnum::General);

        $this->actingAs($member);

        $response = $this->getJson('/api/bars/' . $bar->id . '/members');

        $response->assertOk();
        $response->assertJson(
            fn (AssertableJson $json) =>
            $json
                ->has('data', 3)
                ->has(
                    'data.0',
                    fn (AssertableJson $item) =>
                    $item
                        ->hasAll(['id', 'name'])
                        ->missing('email')
                        ->missing('is_subscribed')
                        ->missing('role')
                        ->etc()
                )
                ->where('data.0.name', 'Alpha Member')
                ->where('data.1.name', 'Beta Member')
                ->where('data.2.name', 'Zeta Owner')
                ->etc()
        );
    }

    public function test_list_bar_members_forbidden_for_non_member(): void
    {
        $owner = User::factory()->create();
        $bar = Bar::factory()->create(['created_user_id' => $owner->id]);
        $owner->joinBarAs($bar, UserRoleEnum::Admin);

        $nonMember = User::factory()->create();
        $this->actingAs($nonMember);

        $this->getJson('/api/bars/' . $bar->id . '/members')->assertForbidden();
    }

    public function test_list_bar_members_not_found_for_unknown_bar(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->getJson('/api/bars/9999/members')->assertNotFound();
    }
}
