<?php

declare(strict_types=1);

namespace Kami\Cocktail\Console\Commands;

use Kami\Cocktail\Models\Bar;
use Illuminate\Console\Command;
use Kami\Cocktail\Models\Cocktail;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Knowledge\KnowledgeSync;

#[\Illuminate\Console\Attributes\Description('Sync the Chinese catalog, generated preparation and search index without replacing bar edits')]
#[\Illuminate\Console\Attributes\Signature('knowledge:sync {--bar= : Refresh only this bar ID} {--gear : Add missing equipment to a specified bar} {--no-index : Do not submit documents to the search engine}')]
final class SyncKnowledge extends Command
{
    public function handle(KnowledgeSync $sync): int
    {
        $bars = Bar::query();
        if ($this->option('bar') !== null) {
            $bars->whereKey($this->option('bar'));
        } elseif ($this->option('gear')) {
            $this->error('Specify --bar when adding missing glassware and utensils.');

            return self::INVALID;
        }

        foreach ($bars->lazyById() as $bar) {
            if ($this->option('gear')) {
                $sync->seedGear($bar->id);
            }
            $changes = $sync->bar($bar->id, linkCatalog: $bar->catalog_version !== null);
            if (!$this->option('no-index') && config('scout.driver')) {
                Ingredient::query()->where('bar_id', $bar->id)->searchable();
                Cocktail::query()->where('bar_id', $bar->id)->searchable();
            }
            $this->line(sprintf('Bar %d · %d ingredient and %d cocktail projections updated.', $bar->id, $changes['ingredients'], $changes['cocktails']));
        }

        return self::SUCCESS;
    }
}
