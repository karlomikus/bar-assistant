<?php

declare(strict_types=1);

namespace Kami\Cocktail\Console\Commands;

use Throwable;
use Kami\Cocktail\Models\Bar;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Kami\Cocktail\Services\MeilisearchService;

#[\Illuminate\Console\Attributes\Description('Using master key is not recommended for API calls. This command will generate a new scoped API key for each bar and update the bar search tokens.')]
#[\Illuminate\Console\Attributes\Signature('bar:setup-meilisearch {--f|force : Force search token update for all bars}')]
class SetupMeilisearch extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (config('scout.driver') !== 'meilisearch') {
            $this->info('Search driver is not set to "meilisearch". Skipping.');

            return Command::SUCCESS;
        }

        $forceTokenChange = (bool) $this->option('force');

        try {
            $this->line('Setting up bar search tokens...');
            /** @var MeilisearchService */
            $meilisearch = resolve(MeilisearchService::class);

            DB::transaction(function () use ($meilisearch, $forceTokenChange) {
                foreach (Bar::query()->lazy() as $bar) {
                    $searchApiKey = $forceTokenChange
                        ? $meilisearch->rotateBarSearchAPIKey($bar->id)
                        : $meilisearch->getBarSearchAPIKey($bar->id);

                    $bar->updateSearchToken($searchApiKey->getUid(), $searchApiKey->getKey());
                }
            });

            // Delete the shared search API key used by older versions. This revokes all
            // tenant tokens that were signed with it.
            $meilisearch->deleteLegacySearchAPIKey();

            Cache::flush();

            $this->info('Meilisearch setup done!');

            return Command::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            $this->error('Unable to request Meilisearch keys. This could mean your Meilisearch instance is not running correctly. Skipping...');

            return Command::INVALID;
        }
    }
}
