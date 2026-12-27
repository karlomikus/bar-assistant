<?php

declare(strict_types=1);

namespace Kami\Cocktail\External\Import;

use Generator;
use Throwable;
use Illuminate\Support\Str;
use Kami\Cocktail\Models\Bar;
use Kami\Cocktail\Models\User;
use Kami\Cocktail\Models\Glass;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Kami\Cocktail\Models\Ingredient;
use Illuminate\Support\Facades\Storage;
use Kami\Cocktail\External\BarOptionsEnum;
use Kami\Cocktail\Knowledge\KnowledgeSync;
use Kami\Cocktail\Models\Enums\BarStatusEnum;
use Kami\Cocktail\Services\IngredientService;
use Kami\Cocktail\Knowledge\DataPackKnowledge;
use Illuminate\Contracts\Filesystem\Filesystem;
use Kami\Cocktail\External\Model\Glass as GlassExternal;
use Kami\Cocktail\Services\Image\StarterMediaCatalogService;
use Kami\Cocktail\External\Model\Cocktail as CocktailExternal;
use Kami\Cocktail\External\Model\Calculator as CalculatorExternal;
use Kami\Cocktail\External\Model\Ingredient as IngredientExternal;

/**
 * Used to import a bar from a datapack, which is a zip file containing JSON files with the bar data and images.
 *
 * The Datapack format is bar assistant specific format, basically containing whole bar data backup.
 * It's also used to import initial bar data (cocktails+ingredients).
 */
class FromDataPack
{
    private readonly Filesystem $uploadsDisk;

    /** @var array<string> */
    private array $barShelf = [];

    /** @var array<string, int> */
    private array $ingredientCalculators = [];

    public function __construct(
        private readonly IngredientService $ingredientRepository,
        private readonly StarterMediaCatalogService $catalogService,
    ) {
        $this->uploadsDisk = Storage::disk('uploads');
    }

    public function process(Filesystem $dataDisk, int $barId, int $userId, ?BarOptionsEnum $flag = null, DataPackMediaMode $mediaMode = DataPackMediaMode::OwnedUpload, ExistingResourcePolicy $existingResourcePolicy = ExistingResourcePolicy::SkipExisting): bool
    {
        $bar = Bar::findOrFail($barId);
        $user = User::findOrFail($userId);

        $catalogVersion = null;
        if ($mediaMode === DataPackMediaMode::StarterCatalog) {
            $catalogVersion = $this->catalogService->releaseVersion($dataDisk);
            $this->catalogService->assertCompletedRelease(
                catalog: Storage::disk('catalog'),
                version: $catalogVersion,
                objects: $this->catalogService->sourceObjects($dataDisk),
            );
        }

        Log::debug(sprintf('Starting datapack import for "%s"', $bar->name));

        $timerStart = microtime(true);
        $bar->setStatus(BarStatusEnum::Provisioning)->save();

        $baseDataFiles = [
            'cocktail_methods' => 'base_methods.json',
            'utensils' => 'base_utensils.json',
            'price_categories' => 'base_price_categories.json',
        ];

        foreach ($baseDataFiles as $table => $file) {
            if ($dataDisk->exists($file)) {
                $this->importBaseData($table, $dataDisk->path($file), $bar->id);
            }
        }

        if ($dataDisk->exists('glasses')) {
            $this->importGlasses($dataDisk, $bar, $user, $mediaMode, $catalogVersion);
        } elseif ($dataDisk->exists('base_glasses.json')) {
            $this->importBaseData('glasses', $dataDisk->path('base_glasses.json'), $bar->id);
        }

        $knowledgeSync = resolve(KnowledgeSync::class);
        if ($mediaMode === DataPackMediaMode::StarterCatalog && $flag !== null) {
            $knowledgeSync->seedGear($bar->id);
        }

        if ($dataDisk->exists('bar_shelf.json')) {
            $this->loadBarShelfFromImportData($dataDisk->path('bar_shelf.json'), $bar->id);
        }

        if ($dataDisk->exists('calculators.json')) {
            $this->importCalculators($dataDisk->path('calculators.json'), $bar->id);
        }

        if ($flag === BarOptionsEnum::Ingredients || $flag === BarOptionsEnum::Cocktails) {
            $this->importIngredients($dataDisk, $bar, $user, $mediaMode, $catalogVersion, $existingResourcePolicy);
        }

        if ($flag === BarOptionsEnum::Cocktails) {
            $this->importBaseCocktails($dataDisk, $bar, $user, $mediaMode, $catalogVersion, $existingResourcePolicy);
        }

        $knowledgeSync->bar($bar->id, linkCatalog: $catalogVersion !== null);
        $bar->catalog_version = $catalogVersion;
        $bar->setStatus(BarStatusEnum::Active)->save();

        if (!empty(config('scout.driver'))) {
            /** @phpstan-ignore-next-line */
            Ingredient::where('bar_id', $bar->id)->searchable();
            /** @phpstan-ignore-next-line */
            Cocktail::where('bar_id', $bar->id)->searchable();
        }

        $timerEnd = microtime(true);

        Log::debug(sprintf('Importing datapack done in "%s" seconds', ($timerEnd - $timerStart)));

        return true;
    }

    private function importBaseData(string $tableName, string $filepath, int $barId): void
    {
        if ($fileContents = file_get_contents($filepath)) {
            $data = json_decode($fileContents, true);
        } else {
            $data = [];
        }

        $importData = array_map(function (array $item) use ($barId) {
            $item['bar_id'] = $barId;
            $item['created_at'] = now();
            $item['updated_at'] = null;

            return $item;
        }, $data);

        // Skip duplicates
        $existing = DB::table($tableName)->select('name')->where('bar_id', $barId)->get()->keyBy(fn ($row) => strtolower((string) $row->name))->toArray();
        $importData = array_filter($importData, function ($item) use ($existing) {
            if (array_key_exists(strtolower((string) $item['name']), $existing)) {
                return false;
            }

            return true;
        });

        DB::table($tableName)->insert($importData);
    }

    private function importCalculators(string $filepath, int $barId): void
    {
        if ($fileContents = file_get_contents($filepath)) {
            $data = json_decode($fileContents, true);
        } else {
            $data = [];
        }

        $existing = DB::table('calculators')->select('name')->where('bar_id', $barId)->get()->keyBy(fn ($row) => strtolower((string) $row->name))->toArray();
        $data = array_filter($data, function ($item) use ($existing) {
            if (array_key_exists(strtolower((string) $item['name']), $existing)) {
                return false;
            }

            return true;
        });

        DB::beginTransaction();
        try {
            foreach ($data as $calculator) {
                $externalCalculator = CalculatorExternal::fromDataPackArray($calculator);
                $calculatorId = DB::table('calculators')->insertGetId([
                    'name' => $externalCalculator->name,
                    'description' => $externalCalculator->description,
                    'bar_id' => $barId,
                    'created_at' => now(),
                    'updated_at' => null,
                ]);
                $this->ingredientCalculators[$externalCalculator->id] = $calculatorId;

                $blocksToInsert = [];
                foreach ($calculator['blocks'] as $cBlock) {
                    $blocksToInsert[] = [
                        'calculator_id' => $calculatorId,
                        'type' => $cBlock['type'],
                        'label' => $cBlock['label'],
                        'variable_name' => $cBlock['variable_name'],
                        'value' => $cBlock['value'],
                        'sort' => $cBlock['sort'],
                        'description' => $cBlock['description'],
                        'settings' => json_encode($cBlock['settings']),
                    ];
                }

                DB::table('calculator_blocks')->insert($blocksToInsert);
            }
        } catch (Throwable) {
            DB::rollBack();
        }
        DB::commit();
    }

    private function importIngredients(Filesystem $dataDisk, Bar $bar, User $user, DataPackMediaMode $mediaMode, ?string $catalogVersion, ExistingResourcePolicy $existingResourcePolicy): void
    {
        $timerStart = microtime(true);

        $existingIngredients = $this->existingResources('ingredients', $bar->id);

        $ingredientsToInsert = [];
        /** @var array<int, array<string, mixed>> $ingredientScalarUpdates */
        $ingredientScalarUpdates = [];
        $parentIngredientsToInsert = [];
        $ingredientPartsToInsert = [];
        $tasteDescriptorsToInsert = [];
        $matchedTasteDescriptorsToInsert = [];
        $imagesToInsert = [];
        $barImagesDir = $bar->getIngredientsDirectory();
        $this->uploadsDisk->makeDirectory($barImagesDir);

        $imagesTimer = 0.0;
        foreach ($this->getDataFromDir('ingredients', $dataDisk) as $fromYield) {
            [$ingredientData, $filePath] = $fromYield;
            $externalIngredient = IngredientExternal::fromDataPackArray($ingredientData);
            $knowledge = DataPackKnowledge::import($ingredientData, $mediaMode, cocktail: false);
            $existingIngredient = $existingIngredients['id:' . $knowledge['catalog_id']]
                ?? $existingIngredients['slug:' . $externalIngredient->id . '-' . $bar->id]
                ?? $existingIngredients['name:' . mb_strtolower($externalIngredient->name)] ?? null;
            if ($existingIngredient) {
                if ($existingResourcePolicy === ExistingResourcePolicy::FillMissingScalars) {
                    $ingredientUnit = $externalIngredient->units?->value;
                    $barSettings = $bar->settings ?? [];
                    if ($externalIngredient->units?->isConvertable() && array_key_exists('default_units', $barSettings)) {
                        $ingredientUnit = $barSettings['default_units'];
                    }

                    $updates = array_filter([
                        'description' => $externalIngredient->description,
                        'origin' => $externalIngredient->origin,
                        'color' => $externalIngredient->color,
                        'sugar_g_per_ml' => $externalIngredient->sugarContent,
                        'acidity' => $externalIngredient->acidity,
                        'distillery' => $externalIngredient->distillery,
                        'units' => $ingredientUnit,
                    ], fn (mixed $value): bool => $value !== null);

                    if (!empty($updates)) {
                        $ingredientScalarUpdates[(int) $existingIngredient->id] = $updates;
                    }

                    if ($externalIngredient->tasteDescriptors !== []) {
                        $matchedTasteDescriptorsToInsert[(int) $existingIngredient->id] = $externalIngredient->tasteDescriptors;
                    }
                }

                continue;
            }

            $ingredientUnit = $externalIngredient->units?->value;
            $barSettings = $bar->settings ?? [];
            if ($externalIngredient->units?->isConvertable() && array_key_exists('default_units', $barSettings)) {
                $ingredientUnit = $barSettings['default_units'];
            }

            $slug = $externalIngredient->id . '-' . $bar->id;
            $ingredientsToInsert[] = [
                ...$knowledge,
                'bar_id' => $bar->id,
                'slug' => $slug,
                'name' => $externalIngredient->name,
                'strength' => $externalIngredient->strength,
                'description' => $externalIngredient->description,
                'origin' => $externalIngredient->origin,
                'color' => $externalIngredient->color,
                'created_user_id' => $user->id,
                'created_at' => $externalIngredient->createdAt ?? now(),
                'updated_at' => $externalIngredient->updatedAt,
                'calculator_id' => $externalIngredient->calculatorId ? $this->ingredientCalculators[$externalIngredient->calculatorId] ?? null : null,
                'sugar_g_per_ml' => $externalIngredient->sugarContent,
                'acidity' => $externalIngredient->acidity,
                'distillery' => $externalIngredient->distillery,
                'units' => $ingredientUnit,
            ];

            if ($externalIngredient->parentId) {
                $parentIngredientsToInsert[$slug] = $externalIngredient->parentId . '-' . $bar->id;
            }

            foreach ($externalIngredient->ingredientParts as $ingredientPart) {
                $ingredientPartsToInsert[$slug][] = $ingredientPart->id . '-' . $bar->id;
            }

            // For performance, manually copy the files and create image references
            $imagesTimerStart = microtime(true);
            foreach ($externalIngredient->images as $image) {
                $baseSrcImagePath = $filePath . $image->getLocalFilePath();
                $fileExtension = pathinfo($baseSrcImagePath, PATHINFO_EXTENSION);
                $targetImagePath = $this->targetImagePath($baseSrcImagePath, $barImagesDir . $slug . '_' . Str::random(6) . '.' . $fileExtension, $mediaMode, $catalogVersion);
                if ($mediaMode === DataPackMediaMode::OwnedUpload) {
                    $this->copyResourceImage($dataDisk, $baseSrcImagePath, $targetImagePath);
                }

                $imagesToInsert[$slug] = [
                    'copyright' => $image->copyright,
                    'file_path' => $targetImagePath,
                    'file_extension' => $fileExtension,
                    'disk' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'uploads',
                    'storage_origin' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'owned',
                    'created_user_id' => $user->id,
                    'sort' => $image->sort,
                    'placeholder_hash' => $image->placeholderHash,
                    'created_at' => now(),
                    'updated_at' => null,
                ];
            }

            if ($externalIngredient->tasteDescriptors !== []) {
                $tasteDescriptorsToInsert[$slug] = $externalIngredient->tasteDescriptors;
            }
            $imageTimerEnd = microtime(true);
            $imagesTimer += ($imageTimerEnd - $imagesTimerStart);
        }

        Log::debug(sprintf('Ingredient image copy completed in %d ms', $imagesTimer * 1000));

        if (empty($ingredientsToInsert) && empty($ingredientScalarUpdates)) {
            Log::debug('No ingredients to import or enrich');
            return;
        }

        DB::transaction(function () use ($bar, $ingredientsToInsert, $ingredientScalarUpdates, $parentIngredientsToInsert, $ingredientPartsToInsert, $imagesToInsert, $tasteDescriptorsToInsert, $matchedTasteDescriptorsToInsert): void {
            foreach ($ingredientScalarUpdates as $ingredientId => $updates) {
                $this->applyNullScalarUpdates('ingredients', $ingredientId, $bar->id, $updates);
            }

            $tasteDescriptorsByIngredientId = $matchedTasteDescriptorsToInsert;

            if (empty($ingredientsToInsert)) {
                $this->insertIngredientTasteDescriptors($tasteDescriptorsByIngredientId);

                return;
            }

            DB::table('ingredients')->insert($ingredientsToInsert);

            $ingredients = DB::table('ingredients')->where('bar_id', $bar->id)->get();
            $barShelfIngredientsToInsert = [];
            $complexIngredientsToInsert = [];

            foreach ($ingredients as $ingredient) {
                if (array_key_exists($ingredient->slug, $imagesToInsert)) {
                    $imagesToInsert[$ingredient->slug]['imageable_type'] = Ingredient::class;
                    $imagesToInsert[$ingredient->slug]['imageable_id'] = $ingredient->id;
                }

                if (array_key_exists($ingredient->slug, $parentIngredientsToInsert)) {
                    $parentSlug = $parentIngredientsToInsert[$ingredient->slug];
                    $parentIngredientId = $ingredients->firstWhere('slug', $parentSlug);
                    if (isset($parentIngredientId->id)) {
                        DB::table('ingredients')->where('slug', $ingredient->slug)->where('bar_id', $bar->id)->update(['parent_ingredient_id' => $parentIngredientId->id]);
                    }
                }

                if (array_key_exists($ingredient->slug, $ingredientPartsToInsert)) {
                    foreach ($ingredientPartsToInsert[$ingredient->slug] as $partSlug) {
                        $ingredientPartId = $ingredients->firstWhere('slug', $partSlug);
                        if (isset($ingredientPartId->id)) {
                            $complexIngredientsToInsert[] = ['main_ingredient_id' => $ingredient->id, 'ingredient_id' => $ingredientPartId->id];
                        }
                    }
                }

                if (in_array($ingredient->slug, $this->barShelf)) {
                    $barShelfIngredientsToInsert[] = ['ingredient_id' => $ingredient->id, 'bar_id' => $bar->id];
                }
            }

            foreach ($tasteDescriptorsToInsert as $slug => $descriptorNames) {
                $ingredient = $ingredients->firstWhere('slug', $slug);
                if (isset($ingredient->id)) {
                    $tasteDescriptorsByIngredientId[(int) $ingredient->id] = $descriptorNames;
                }
            }

            $this->insertIngredientTasteDescriptors($tasteDescriptorsByIngredientId);

            if (count($complexIngredientsToInsert) > 0) {
                DB::table('complex_ingredients')->insert($complexIngredientsToInsert);
            }

            if (count($barShelfIngredientsToInsert) > 0) {
                DB::table('bar_ingredients')->insert($barShelfIngredientsToInsert);
            }

            if (count($imagesToInsert) > 0) {
                DB::table('images')->insert(array_values($imagesToInsert));
            }
        });

        $this->ingredientRepository->rebuildMaterializedPath($bar->id);

        $timerEnd = microtime(true);
        Log::debug(sprintf('Ingredients import completed in %d ms', ($timerEnd - $timerStart) * 1000));
    }

    /**
     * @param array<int, string[]> $tasteDescriptorsByIngredientId
     */
    private function insertIngredientTasteDescriptors(array $tasteDescriptorsByIngredientId): void
    {
        if (count($tasteDescriptorsByIngredientId) === 0) {
            return;
        }

        // Descriptors not found in the static taste_descriptors table are removed.
        // Ingredients that already have descriptors attached are skipped.
        $descriptorIds = DB::table('taste_descriptors')->pluck('id', 'normalized_name');
        $ingredientIdsWithDescriptors = DB::table('ingredient_taste_descriptor')
            ->whereIn('ingredient_id', array_keys($tasteDescriptorsByIngredientId))
            ->pluck('ingredient_id')
            ->all();

        $ingredientTasteDescriptorsToInsert = [];
        foreach ($tasteDescriptorsByIngredientId as $ingredientId => $descriptorNames) {
            if (in_array($ingredientId, $ingredientIdsWithDescriptors, true)) {
                continue;
            }

            $attached = [];
            foreach ($descriptorNames as $descriptorName) {
                $normalizedName = mb_strtolower(trim($descriptorName));
                if ($normalizedName === '' || in_array($normalizedName, $attached, true)) {
                    continue;
                }

                $descriptorId = $descriptorIds->get($normalizedName);
                if ($descriptorId === null) {
                    continue;
                }

                $attached[] = $normalizedName;
                $ingredientTasteDescriptorsToInsert[] = ['ingredient_id' => $ingredientId, 'taste_descriptor_id' => (int) $descriptorId];
            }
        }

        if (count($ingredientTasteDescriptorsToInsert) > 0) {
            DB::table('ingredient_taste_descriptor')->insert($ingredientTasteDescriptorsToInsert);
        }
    }

    private function importGlasses(Filesystem $dataDisk, Bar $bar, User $user, DataPackMediaMode $mediaMode, ?string $catalogVersion): void
    {
        $timerStart = microtime(true);

        $existingGlasses = DB::table('glasses')
            ->select('name')
            ->where('bar_id', $bar->id)
            ->get()
            ->map(fn ($glass) => Str::slug((string) $glass->name))
            ->values()
            ->all();

        $glassesToInsert = [];
        $glassImages = [];
        $barImagesDir = 'glasses/' . $bar->id . '/';
        $this->uploadsDisk->makeDirectory($barImagesDir);

        $imagesTimer = 0.0;
        foreach ($this->getDataFromDir('glasses', $dataDisk) as $fromYield) {
            [$glassArray, $filePath] = $fromYield;
            $externalGlass = GlassExternal::fromDataPackArray($glassArray);
            $slugKey = Str::slug((string) $externalGlass->name);
            if (in_array($slugKey, $existingGlasses, true)) {
                continue;
            }
            $existingGlasses[] = $slugKey;

            $glassesToInsert[$slugKey] = [
                'bar_id' => $bar->id,
                'name' => $externalGlass->name,
                'description' => $externalGlass->description,
                'volume' => $externalGlass->volume,
                'volume_units' => $externalGlass->volumeUnits,
                'created_at' => now(),
                'updated_at' => null,
            ];

            $imagesTimerStart = microtime(true);
            foreach ($externalGlass->images as $image) {
                $baseSrcImagePath = $filePath . $image->getLocalFilePath();
                $fileExtension = pathinfo($baseSrcImagePath, PATHINFO_EXTENSION);
                $targetImagePath = $this->targetImagePath($baseSrcImagePath, $barImagesDir . $slugKey . '_' . Str::random(6) . '.' . $fileExtension, $mediaMode, $catalogVersion);
                if ($mediaMode === DataPackMediaMode::OwnedUpload) {
                    $this->copyResourceImage($dataDisk, $baseSrcImagePath, $targetImagePath);
                }

                $glassImages[$slugKey][] = [
                    'imageable_type' => Glass::class,
                    'copyright' => $image->copyright,
                    'file_path' => $targetImagePath,
                    'file_extension' => $fileExtension,
                    'disk' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'uploads',
                    'storage_origin' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'owned',
                    'created_user_id' => $user->id,
                    'sort' => $image->sort,
                    'placeholder_hash' => $image->placeholderHash,
                    'created_at' => now(),
                    'updated_at' => null,
                ];
            }
            $imageTimerEnd = microtime(true);
            $imagesTimer += ($imageTimerEnd - $imagesTimerStart);
        }

        Log::debug(sprintf('Glass image copy completed in %d ms', $imagesTimer * 1000));

        if (empty($glassesToInsert)) {
            Log::debug('No glasses to import');

            return;
        }

        DB::beginTransaction();
        DB::table('glasses')->insert(array_values($glassesToInsert));

        $glasses = DB::table('glasses')->select('id', 'name')->where('bar_id', $bar->id)->get();

        $imagesToInsert = [];
        foreach ($glasses as $glass) {
            $slugKey = Str::slug((string) $glass->name);
            if (isset($glassImages[$slugKey])) {
                foreach ($glassImages[$slugKey] as $imageRow) {
                    $imageRow['imageable_id'] = $glass->id;
                    $imagesToInsert[] = $imageRow;
                }
            }
        }

        if (count($imagesToInsert) > 0) {
            DB::table('images')->insert($imagesToInsert);
        }

        DB::commit();

        $timerEnd = microtime(true);
        Log::debug(sprintf('Glasses import completed in %d ms', ($timerEnd - $timerStart) * 1000));
    }

    private function importBaseCocktails(Filesystem $dataDisk, Bar $bar, User $user, DataPackMediaMode $mediaMode, ?string $catalogVersion, ExistingResourcePolicy $existingResourcePolicy): void
    {
        $timerStart = microtime(true);

        $dbIngredients = DB::table('ingredients')->where('bar_id', $bar->id)->get(['id', 'slug', 'catalog_id', 'name']);
        $byCatalog = $dbIngredients->whereNotNull('catalog_id')->pluck('id', 'catalog_id')->all();
        $bySlug = $dbIngredients->pluck('id', 'slug')->all();
        $byName = $dbIngredients->mapWithKeys(static fn ($row): array => [mb_strtolower($row->name) => $row->id])->all();
        $resolveIngredient = static fn (IngredientExternal $ingredient): ?int =>
            $byCatalog[$ingredient->id] ?? $bySlug[$ingredient->id . '-' . $bar->id] ?? $byName[mb_strtolower($ingredient->name)] ?? null;
        $dbGlasses = DB::table('glasses')->select('id', DB::raw('LOWER(name) AS name'))->where('bar_id', $bar->id)->get()->keyBy('name')->map(fn ($row) => $row->id)->toArray();
        $dbMethods = DB::table('cocktail_methods')->select('id', DB::raw('LOWER(name) AS name'))->where('bar_id', $bar->id)->get()->keyBy('name')->map(fn ($row) => $row->id)->toArray();
        $existingCocktails = $this->existingResources('cocktails', $bar->id);

        $cocktailImages = [];
        $uniqueTags = [];
        $cocktailTagsMap = [];
        $newCocktails = [];
        /** @var array<int, array<string, mixed>> $cocktailScalarUpdates */
        $cocktailScalarUpdates = [];
        $newCocktailIngredients = [];
        $newCocktailSubstituteIngredients = [];
        $cocktailUtensilsMap = [];
        $cocktailParentMap = [];
        $barImagesDir = 'cocktails/' . $bar->id . '/';
        $this->uploadsDisk->makeDirectory($barImagesDir);

        $imagesTimer = 0.0;
        foreach ($this->getDataFromDir('cocktails', $dataDisk) as $fromYield) {
            [$cocktail, $filePath] = $fromYield;

            $externalCocktail = CocktailExternal::fromDataPackArray($cocktail);
            $ingredientRefs = [];
            foreach ($externalCocktail->ingredients as $line) {
                $ingredientRefs[$line->ingredient->id] = $resolveIngredient($line->ingredient);
            }
            $knowledge = DataPackKnowledge::import($cocktail, $mediaMode, cocktail: true, ingredientRefs: $ingredientRefs);
            $existingCocktail = $existingCocktails['id:' . $knowledge['catalog_id']]
                ?? $existingCocktails['slug:' . $externalCocktail->id . '-' . $bar->id]
                ?? $existingCocktails['name:' . mb_strtolower($externalCocktail->name)] ?? null;
            if ($existingCocktail) {
                if ($existingResourcePolicy === ExistingResourcePolicy::FillMissingScalars) {
                    $updates = array_filter([
                        'description' => $externalCocktail->description,
                        'source' => $externalCocktail->source,
                        'garnish' => $externalCocktail->garnish,
                        'abv' => $externalCocktail->abv,
                        'year' => $externalCocktail->year,
                        'author' => $externalCocktail->author,
                        'origin_bar' => $externalCocktail->originBar,
                    ], fn (mixed $value): bool => $value !== null);

                    if (!empty($updates)) {
                        $cocktailScalarUpdates[(int) $existingCocktail->id] = $updates;
                    }
                }

                continue;
            }

            $slug = $externalCocktail->id . '-' . $bar->id;

            $newCocktails[] = [
                ...$knowledge,
                'slug' => $slug,
                'name' => $externalCocktail->name,
                'instructions' => $externalCocktail->instructions,
                'description' => $externalCocktail->description,
                'garnish' => $externalCocktail->garnish,
                'source' => $externalCocktail->source,
                'abv' => $externalCocktail->abv,
                'created_user_id' => $user->id,
                'glass_id' => $dbGlasses[mb_strtolower($externalCocktail->glass ?? '', 'UTF-8')] ?? null,
                'cocktail_method_id' => $dbMethods[mb_strtolower($externalCocktail->method ?? '', 'UTF-8')] ?? null,
                'bar_id' => $bar->id,
                'created_at' => $externalCocktail->createdAt ?? now(),
                'updated_at' => $externalCocktail->updatedAt,
                'year' => $externalCocktail->year,
                'author' => $externalCocktail->author,
                'origin_bar' => $externalCocktail->originBar,
            ];

            if ($externalCocktail->parentCocktailId) {
                $cocktailParentMap[$slug] = $externalCocktail->parentCocktailId . '-' . $bar->id;
            }

            foreach ($externalCocktail->tags as $tag) {
                $tag = trim($tag);
                if (!in_array($tag, $uniqueTags)) {
                    $uniqueTags[] = $tag;
                }
                $cocktailTagsMap[$slug][] = $tag;
            }

            foreach ($externalCocktail->utensils as $utensil) {
                $cocktailUtensilsMap[$slug][] = trim($utensil);
            }

            $sort = 1;
            foreach ($externalCocktail->ingredients as $cocktailIngredient) {
                $matchedIngredientId = $ingredientRefs[$cocktailIngredient->ingredient->id];
                if (!$matchedIngredientId) {
                    Log::warning(sprintf('Unable to match ingredient "%s" to cocktail "%s"', $cocktailIngredient->ingredient->name, $externalCocktail->name));
                    continue;
                }

                $newCocktailIngredients[$slug][] = [
                    'ingredient_id' => $matchedIngredientId,
                    'amount' => $cocktailIngredient->amount->amountMin,
                    'amount_max' => $cocktailIngredient->amount->amountMax,
                    'units' => $cocktailIngredient->amount->units->value,
                    'optional' => $cocktailIngredient->optional,
                    'is_specified' => $cocktailIngredient->isSpecified,
                    'note' => $cocktailIngredient->note,
                    'sort' => $sort,
                ];

                foreach ($cocktailIngredient->substitutes as $substitute) {
                    $matchedSubIngredientId = $resolveIngredient($substitute->ingredient);
                    if (!$matchedSubIngredientId) {
                        Log::warning(sprintf('Unable to match substitute ingredient "%s" to cocktail "%s"', $substitute->ingredient->name, $externalCocktail->name));
                        continue;
                    }

                    $newCocktailSubstituteIngredients[$slug][$sort][] = [
                        'ingredient_id' => $matchedSubIngredientId,
                        'amount' => $substitute->amount->amountMin,
                        'amount_max' => $substitute->amount->amountMax,
                        'units' => $substitute->amount->units->value,
                    ];
                }
                $sort++;
            }

            // For performance, manually copy the files and create image references
            $imagesTimerStart = microtime(true);
            foreach ($externalCocktail->images as $image) {
                $baseSrcImagePath = $filePath . $image->getLocalFilePath();
                $fileExtension = pathinfo($baseSrcImagePath, PATHINFO_EXTENSION);
                $targetImagePath = $this->targetImagePath($baseSrcImagePath, $barImagesDir . $slug . '_' . Str::random(6) . '.' . $fileExtension, $mediaMode, $catalogVersion);
                if ($mediaMode === DataPackMediaMode::OwnedUpload) {
                    $this->copyResourceImage($dataDisk, $baseSrcImagePath, $targetImagePath);
                }

                $cocktailImages[$slug][] = [
                    'imageable_type' => Cocktail::class,
                    'copyright' => $image->copyright,
                    'file_path' => $targetImagePath,
                    'file_extension' => $fileExtension,
                    'disk' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'uploads',
                    'storage_origin' => $mediaMode === DataPackMediaMode::StarterCatalog ? 'catalog' : 'owned',
                    'created_user_id' => $user->id,
                    'sort' => $image->sort,
                    'placeholder_hash' => $image->placeholderHash,
                    'created_at' => now(),
                    'updated_at' => null,
                ];
            }
            $imageTimerEnd = microtime(true);
            $imagesTimer += ($imageTimerEnd - $imagesTimerStart);
        }

        Log::debug(sprintf('Cocktail image copy completed in %d ms', $imagesTimer * 1000));

        if (empty($newCocktails) && empty($cocktailScalarUpdates)) {
            Log::debug('No cocktails to import or enrich');
            return;
        }

        DB::transaction(function () use ($bar, $cocktailScalarUpdates, $uniqueTags, $cocktailTagsMap, $newCocktails, $newCocktailIngredients, $newCocktailSubstituteIngredients, $cocktailUtensilsMap, $cocktailParentMap, $cocktailImages): void {
            foreach ($cocktailScalarUpdates as $cocktailId => $updates) {
                $this->applyNullScalarUpdates('cocktails', $cocktailId, $bar->id, $updates);
            }

            if (empty($newCocktails)) {
                return;
            }

            $tagsToInsert = [];
            $existingTags = DB::table('tags')->where('bar_id', $bar->id)->pluck('name')->all();
            foreach (array_diff($uniqueTags, $existingTags) as $tag) {
                $tagsToInsert[] = ['bar_id' => $bar->id, 'name' => $tag];
            }
            DB::table('tags')->insert($tagsToInsert);

            DB::table('cocktails')->insert($newCocktails);
            $tags = DB::table('tags')->where('bar_id', $bar->id)->get();
            $cocktails = DB::table('cocktails')->select('slug', 'id')->where('bar_id', $bar->id)->get();
            $existingsUtensils = DB::table('utensils')->select('name', 'id')->where('bar_id', $bar->id)->get();
            $cocktailIngredientsToInsert = [];
            $imagesToInsert = [];
            $cocktailTagsToInsert = [];
            $cocktailUtensilsToInsert = [];
            foreach ($cocktails as $cocktail) {
                // Add tags
                if (isset($cocktailTagsMap[$cocktail->slug])) {
                    foreach ($cocktailTagsMap[$cocktail->slug] as $tag) {
                        $cocktailTagsToInsert[] = ['cocktail_id' => $cocktail->id, 'tag_id' => $tags->where('name', $tag)->first()->id];
                    }
                }

                // Add utensils
                if (isset($cocktailUtensilsMap[$cocktail->slug])) {
                    foreach ($cocktailUtensilsMap[$cocktail->slug] as $utensil) {
                        $cocktailUtensilsToInsert[] = ['cocktail_id' => $cocktail->id, 'utensil_id' => $existingsUtensils->where('name', $utensil)->first()->id];
                    }
                }

                // Add cocktail id to images
                if (isset($cocktailImages[$cocktail->slug])) {
                    $imagesWithAssignedCocktail = array_map(function ($row) use ($cocktail) {
                        $row['imageable_id'] = $cocktail->id;

                        return $row;
                    }, $cocktailImages[$cocktail->slug]);

                    $imagesToInsert = array_merge($imagesWithAssignedCocktail, $imagesToInsert);
                }

                // Add cocktail id to cocktail ingredients
                if (isset($newCocktailIngredients[$cocktail->slug])) {
                    $cocktailIngredientsWithAssignedCocktail = array_map(function ($row) use ($cocktail) {
                        $row['cocktail_id'] = $cocktail->id;

                        return $row;
                    }, $newCocktailIngredients[$cocktail->slug]);

                    $cocktailIngredientsToInsert = array_merge($cocktailIngredientsWithAssignedCocktail, $cocktailIngredientsToInsert);
                }

                // Add parent cocktail id
                if (isset($cocktailParentMap[$cocktail->slug])) {
                    $parentSlug = $cocktailParentMap[$cocktail->slug];
                    $parentCocktailId = $cocktails->firstWhere('slug', $parentSlug);
                    if (isset($parentCocktailId->id)) {
                        DB::table('cocktails')->where('slug', $cocktail->slug)->where('bar_id', $bar->id)->update(['parent_cocktail_id' => $parentCocktailId->id]);
                    }
                }
            }
            DB::table('cocktail_ingredients')->insert($cocktailIngredientsToInsert);
            DB::table('cocktail_tag')->insert($cocktailTagsToInsert);
            DB::table('cocktail_utensil')->insert($cocktailUtensilsToInsert);

            $cocktailIngredients = DB::table('cocktail_ingredients')
                ->select('cocktail_ingredients.id AS cocktail_ingredient_id', 'cocktails.slug', 'cocktail_ingredients.sort')
                ->join('cocktails', 'cocktails.id', '=', 'cocktail_ingredients.cocktail_id')
                ->where('cocktails.bar_id', $bar->id)
                ->get();
            $cocktailSubIngredientsToInsert = [];
            foreach ($cocktailIngredients as $cocktailIngredient) {
                if (!isset($newCocktailSubstituteIngredients[$cocktailIngredient->slug][$cocktailIngredient->sort])) {
                    continue;
                }

                $cocktailIngredientSubstituteWithAssignedCocktailIngredient = array_map(function ($row) use ($cocktailIngredient) {
                    $row['cocktail_ingredient_id'] = $cocktailIngredient->cocktail_ingredient_id;

                    return $row;
                }, $newCocktailSubstituteIngredients[$cocktailIngredient->slug][$cocktailIngredient->sort]);

                $cocktailSubIngredientsToInsert = array_merge($cocktailIngredientSubstituteWithAssignedCocktailIngredient, $cocktailSubIngredientsToInsert);
            }
            DB::table('cocktail_ingredient_substitutes')->insert($cocktailSubIngredientsToInsert);

            DB::table('images')->insert($imagesToInsert);
        });

        $timerEnd = microtime(true);
        Log::debug(sprintf('Cocktails import completed in %d ms', ($timerEnd - $timerStart) * 1000));
    }

    /** @return array<string, \stdClass> */
    private function existingResources(string $table, int $barId): array
    {
        $resources = [];
        foreach (DB::table($table)->where('bar_id', $barId)->get(['id', 'catalog_id', 'name', 'slug']) as $row) {
            if ($row->catalog_id !== null) {
                $resources['id:' . $row->catalog_id] = $row;
            } else {
                $resources['name:' . mb_strtolower($row->name)] = $row;
            }
            $resources['slug:' . $row->slug] = $row;
        }

        return $resources;
    }

    /** @param array<string, mixed> $updates */
    private function applyNullScalarUpdates(string $table, int $resourceId, int $barId, array $updates): void
    {
        foreach ($updates as $field => $value) {
            DB::table($table)
                ->where('id', $resourceId)
                ->where('bar_id', $barId)
                ->whereNull($field)
                ->update([$field => $value]);
        }
    }

    private function copyResourceImage(Filesystem $dataDisk, string $baseSrcImagePath, string $targetImagePath): void
    {
        if (!$dataDisk->exists($baseSrcImagePath)) {
            return;
        }

        $stream = $dataDisk->readStream($baseSrcImagePath);
        if (is_resource($stream)) {
            $this->uploadsDisk->writeStream($targetImagePath, $stream);
            fclose($stream);
        }
    }

    private function targetImagePath(string $sourcePath, string $ownedPath, DataPackMediaMode $mediaMode, ?string $catalogVersion): string
    {
        if ($mediaMode === DataPackMediaMode::OwnedUpload) {
            return $ownedPath;
        }

        if ($catalogVersion === null) {
            throw new \LogicException('Catalog import requires a release version');
        }

        return 'catalog/' . $catalogVersion . '/' . $sourcePath;
    }

    private function getDataFromDir(string $dir, Filesystem $dataDisk): Generator
    {
        foreach ($dataDisk->directories($dir) as $diskDirPath) {
            if ($fileContents = file_get_contents($dataDisk->path($diskDirPath . '/data.json'))) {
                yield [
                    json_decode($fileContents, true),
                    $diskDirPath,
                ];
            }
        }
    }

    private function loadBarShelfFromImportData(string $filename, int $barId): void
    {
        if ($data = file_get_contents($filename)) {
            $ingredients = json_decode($data, true);

            $this->barShelf = array_map(fn (string $slug) => $slug . '-' . $barId, $ingredients);
        }
    }
}
