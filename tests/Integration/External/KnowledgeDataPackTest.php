<?php

declare(strict_types=1);

namespace Tests\Integration\External;

use ZipArchive;
use Tests\TestCase;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Storage;
use Kami\Cocktail\External\BarOptionsEnum;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\External\Export\ToDataPack;
use Illuminate\Validation\ValidationException;
use Kami\Cocktail\Knowledge\DataPackKnowledge;
use Kami\Cocktail\External\Import\FromDataPack;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Kami\Cocktail\External\Import\DataPackMediaMode;
use Kami\Cocktail\Services\Image\ImageStorageService;

final class KnowledgeDataPackTest extends TestCase
{
    use RefreshDatabase;

    public function test_zip_round_trip_rebinds_the_two_occurrences_and_preserves_only_their_own_substitutes(): void
    {
        config(['scout.driver' => null]);
        Storage::fake('uploads');
        $export = Storage::fake('exports');
        $import = Storage::fake('knowledge-import');
        $member = $this->setupBarMembership();
        $this->actingAs($member->user);
        $headers = ['Bar-Assistant-Bar-Id' => $member->bar_id];
        $gin = Ingredient::factory()->for($member->bar)->create(['name' => 'Gin', 'catalog_id' => 'gin', 'strength' => 40.0]);
        $other = Ingredient::factory()->for($member->bar)->create(['name' => 'Other gin']);
        resolve(KnowledgeSync::class)->bar($member->bar_id);
        $this->patchJson('/api/ingredients/' . $gin->id . '/knowledge', ['zh' => ['name' => '基酒甲']], $headers)->assertOk();
        $this->postJson('/api/cocktails', [
            'name' => 'House sour',
            'instructions' => 'Shake with ice then strain.',
            'practice_water_ml' => 5.125,
            'ingredients' => [
                ['ingredient_id' => $gin->id, 'amount' => 15, 'units' => 'ml', 'sort' => 1, 'substitutes' => [['ingredient_id' => $other->id, 'amount' => 12, 'units' => 'ml']]],
                ['ingredient_id' => $gin->id, 'amount' => 5, 'units' => 'ml', 'sort' => 2],
            ],
        ], $headers)->assertCreated();
        $cocktail = Cocktail::sole();
        $steps = $cocktail->preparation['steps'];
        // The same gin is added twice, in the opposite order from the ingredient table.
        [$steps[0], $steps[1], $steps[2], $steps[3]] = [$steps[2], $steps[3], $steps[0], $steps[1]];
        $steps[0]['description_zh'] = '先量取较小的一份。';
        $ice = array_search('ice', array_column($steps, 'action'), true);
        $this->assertNotFalse($ice);
        $steps[$ice]['ice_kind'] = 'crushed';
        $steps[$ice]['ice_ml'] = 76.5;
        $this->patchJson('/api/cocktails/' . $cocktail->id . '/knowledge', [
            'difficulty' => 3, 'zh' => ['name' => '特调甲'], 'steps' => $steps,
        ], $headers)->assertOk()->assertJsonPath('data.steps_manual', true);

        $file = new ToDataPack($export, new ImageStorageService())->process($member->bar_id, 'knowledge.zip');
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($export->path($file)));
        $this->assertTrue($zip->extractTo($import->path('/')));
        $zip->close();
        $record = $import->json('cocktails/' . $cocktail->getExternalId() . '/data.json');
        $this->assertArrayNotHasKey('ingredient_id', $record['knowledge_overrides']['steps'][0]);
        $this->assertSame($gin->getExternalId(), $record['knowledge_overrides']['steps'][0]['ingredient_ref']);
        $this->assertArrayNotHasKey('ingredient_ref', $record['knowledge_overrides']['steps'][$ice]);
        $this->assertSame(76.5, $record['knowledge_overrides']['steps'][$ice]['ice_ml']);

        $target = $this->setupBarMembership();
        $this->actingAs($target->user);
        $service = resolve(FromDataPack::class);
        $service->process($import, $target->bar_id, $target->user_id, BarOptionsEnum::Cocktails);
        $copy = Cocktail::query()->where('bar_id', $target->bar_id)->sole();
        $imported = Ingredient::query()->where('bar_id', $target->bar_id)->where('catalog_id', 'gin')->sole();
        $this->assertNotEquals($gin->id, $imported->id);
        $this->assertSame('基酒甲', $imported->zh['name']);
        $this->assertSame('特调甲', $copy->zh['name']);
        $this->assertSame(3, $copy->difficulty);
        $this->assertSame(5.125, $copy->knowledge_overrides['practice_water_ml']);
        $this->assertSame('crushed', $copy->preparation['steps'][$ice]['ice_kind']);
        $this->assertSame(76.5, $copy->preparation['steps'][$ice]['ice_ml']);
        $this->assertNull($copy->preparation['steps'][$ice]['ingredient_id']);
        $this->assertTrue($copy->preparation['steps_manual']);
        $this->assertTrue($copy->preparation['difficulty_profile']['manual']);
        $this->assertSame($imported->id, $copy->preparation['steps'][0]['ingredient_id']);
        $this->assertSame(5.0, (float) $copy->preparation['steps'][0]['amount']);
        $this->assertSame(15.0, (float) $copy->preparation['steps'][2]['amount']);
        $this->assertSame('先量取较小的一份。', $copy->preparation['steps'][0]['description_zh']);
        $this->assertSame($imported->id, $copy->preparation['steps'][2]['ingredient_id']);
        $this->assertCount(1, $copy->ingredients[0]->substitutes);
        $this->assertCount(0, $copy->ingredients[1]->substitutes);
        $this->assertSame($target->bar_id, $copy->ingredients[0]->substitutes[0]->ingredient->bar_id);
        $this->assertDatabaseMissing('utensils', ['bar_id' => $target->bar_id]);
        $this->assertDatabaseMissing('glasses', ['bar_id' => $target->bar_id]);
        $service->process($import, $target->bar_id, $target->user_id, BarOptionsEnum::Cocktails);
        $this->assertDatabaseCount('cocktails', 2);
        $this->assertDatabaseCount('ingredients', 4);
        $this->assertDatabaseCount('cocktail_ingredients', 4);
        $this->assertDatabaseCount('cocktail_ingredient_substitutes', 2);
        $this->assertDatabaseCount('bar_ingredients', 0);
        $this->assertDatabaseCount('user_ingredients', 0);

        // A removed recipe line must not make the entire archive impossible to import.
        $copy->setRelation('ingredients', $copy->ingredients->take(0));
        $withoutOrphan = DataPackKnowledge::export($copy, ['ingredients' => []]);
        $this->assertArrayNotHasKey('steps', $withoutOrphan['knowledge_overrides']);
        $this->assertSame('特调甲', $withoutOrphan['knowledge_overrides']['zh']['name']);
        $this->assertNotEmpty($copy->knowledge_overrides['steps']);
    }

    public function test_data_pack_rejects_a_step_that_references_an_ingredient_outside_this_recipe(): void
    {
        $this->expectException(ValidationException::class);
        DataPackKnowledge::import(
            ['knowledge_overrides' => ['steps' => [['ingredient_ref' => 'unrelated']]]],
            DataPackMediaMode::OwnedUpload,
            true,
            ['gin' => 123],
        );
    }

    public function test_equipment_is_added_only_on_request_and_duplicates_are_never_created(): void
    {
        $member = $this->setupBarMembership();
        $other = $this->setupBarMembership();
        $this->artisan('knowledge:sync', ['--no-index' => true])->assertSuccessful();
        $this->assertDatabaseCount('glasses', 0);
        $this->assertDatabaseCount('utensils', 0);
        $this->artisan('knowledge:sync', ['--gear' => true, '--no-index' => true])->assertExitCode(2);
        foreach ([1, 2] as $pass) {
            $this->artisan('knowledge:sync', ['--gear' => true, '--bar' => $member->bar_id, '--no-index' => true])->assertSuccessful();
            $this->assertDatabaseCount('glasses', 21);
            $this->assertDatabaseCount('utensils', 25);
            $this->assertDatabaseMissing('glasses', ['bar_id' => $other->bar_id]);
            $this->assertDatabaseMissing('utensils', ['bar_id' => $other->bar_id]);
        }
    }
}
