<?php

declare(strict_types=1);

namespace Kami\Cocktail\External\Export;

use ZipArchive;
use Carbon\Carbon;
use Kami\Cocktail\Models\Glass;
use Illuminate\Support\Facades\DB;
use Kami\Cocktail\Models\Cocktail;
use Illuminate\Support\Facades\Log;
use Kami\Cocktail\Models\Calculator;
use Kami\Cocktail\Models\Ingredient;
use Kami\Cocktail\Models\BarIngredient;
use Kami\RecipeUtils\UnitConverter\Units;
use Illuminate\Contracts\Filesystem\Cloud;
use Illuminate\Container\Attributes\Storage;
use Kami\Cocktail\Knowledge\DataPackKnowledge;
use Kami\Cocktail\External\ForceUnitConvertEnum;
use Kami\Cocktail\Services\Image\ImageStorageService;
use Kami\Cocktail\Exceptions\ImageFileNotFoundException;
use Kami\Cocktail\External\Model\Glass as GlassExternal;
use Kami\Cocktail\Exceptions\ExportFileNotCreatedException;
use Kami\Cocktail\External\Model\Cocktail as CocktailExternal;
use Kami\Cocktail\External\Model\Calculator as CalculatorExternal;
use Kami\Cocktail\External\Model\Ingredient as IngredientExternal;

/**
 * Datapack is a zip archive containing all data required to move to another Bar Assistant instance.
 *
 * @package Kami\Cocktail\External\Export
 */
class ToDataPack
{
    /** @var string[] */
    private array $temporaryImagePaths = [];

    public function __construct(
        #[Storage('exports')]
        private readonly Cloud $file,
        private readonly ImageStorageService $imageStorage,
    ) {
    }

    public function process(int $barId, ?string $filename = null, ForceUnitConvertEnum $units = ForceUnitConvertEnum::Original): string
    {
        if (!$filename) {
            throw new \Exception('Export filename is required');
        }

        $toUnits = null;
        if ($units !== ForceUnitConvertEnum::Original) {
            $toUnits = Units::tryFrom($units->value);
        }

        $version = config('bar-assistant.version');
        $meta = [
            'version' => $version,
            'date' => Carbon::now()->toAtomString(),
            'called_from' => self::class,
        ];

        $tempFilePath = tempnam(sys_get_temp_dir(), 'cocktail_export');
        Log::debug(sprintf('Exporting datapack to temporary file "%s"', $tempFilePath));

        try {
            $zip = new ZipArchive();

            if ($zip->open($tempFilePath, ZipArchive::CREATE) !== true) {
                $message = sprintf('Error creating zip archive with filepath "%s"', $tempFilePath);

                throw new ExportFileNotCreatedException($message);
            }

            $this->dumpCocktails($barId, $zip, $toUnits);
            $this->dumpIngredients($barId, $zip, $toUnits);
            $this->dumpGlasses($barId, $zip);
            $this->dumpBaseData($barId, $zip);
            $this->dumpCalculators($barId, $zip);

            if ($metaContent = json_encode($meta)) {
                $zip->addFromString('_meta.json', $metaContent);
            }
        } finally {
            $zip->close();
            foreach ($this->temporaryImagePaths as $path) {
                $this->imageStorage->deleteTemporaryFile($path);
            }
            $this->temporaryImagePaths = [];
        }

        $fullPath = $barId . '/' . $filename;
        Log::debug(sprintf('Moving datapack temporary file from "%s" to exports disk at "%s"', $tempFilePath, $fullPath));
        $this->file->makeDirectory((string) $barId);
        $stream = fopen($tempFilePath, 'r');
        if ($stream === false) {
            throw new ExportFileNotCreatedException('Could not read temporary export file contents');
        }

        try {
            $this->file->put($fullPath, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
            unlink($tempFilePath);
        }

        return $fullPath;
    }

    private function dumpCocktails(int $barId, ZipArchive &$zip, ?Units $toUnits = null): void
    {
        $cocktails = Cocktail::with(
            'ingredients.ingredient',
            'ingredients.ingredient.parentIngredient',
            'ingredients.substitutes.ingredient.parentIngredient',
            'images.imageable',
            'glass',
            'method',
            'tags',
            'utensils',
            'parentCocktail',
        )->where('bar_id', $barId)->get();

        /** @var Cocktail $cocktail */
        foreach ($cocktails as $cocktail) {
            $data = CocktailExternal::fromModel($cocktail, true, $toUnits);

            /** @var \Kami\Cocktail\Models\Image $img */
            foreach ($cocktail->images as $img) {
                try {
                    $this->addImage($zip, $img, 'cocktails/' . $cocktail->getExternalId() . '/' . $img->getExternalId());
                } catch (ImageFileNotFoundException $e) {
                    Log::warning($e->getMessage());
                }
            }

            $cocktailExportData = $this->prepareDataOutput(DataPackKnowledge::export($cocktail, $data->toDataPackArray()));

            $zip->addFromString('cocktails/' . $cocktail->getExternalId() . '/data.json', $cocktailExportData);
        }
    }

    private function dumpIngredients(int $barId, ZipArchive &$zip, ?Units $toUnits = null): void
    {
        $ingredients = Ingredient::with('images.imageable', 'calculator', 'prices.priceCategory', 'ingredientParts.ingredient.parentIngredient', 'ancestors', 'parentIngredient', 'tasteDescriptors')->where('bar_id', $barId)->get();

        /** @var Ingredient $ingredient */
        foreach ($ingredients as $ingredient) {
            $data = IngredientExternal::fromModel($ingredient, true, $toUnits);

            /** @var \Kami\Cocktail\Models\Image $img */
            foreach ($ingredient->images as $img) {
                $this->addImage($zip, $img, 'ingredients/' . $ingredient->getExternalId() . '/' . $img->getExternalId());
            }

            $ingredientExportData = $this->prepareDataOutput(DataPackKnowledge::export($ingredient, $data->toDataPackArray()));

            $zip->addFromString('ingredients/' . $ingredient->getExternalId() . '/data.json', $ingredientExportData);
        }
    }

    private function dumpGlasses(int $barId, ZipArchive &$zip): void
    {
        $glasses = Glass::with('images.imageable')->where('bar_id', $barId)->get();

        /** @var Glass $glass */
        foreach ($glasses as $glass) {
            $data = GlassExternal::fromModel($glass, true);

            /** @var \Kami\Cocktail\Models\Image $img */
            foreach ($glass->images as $img) {
                try {
                    $this->addImage($zip, $img, 'glasses/' . $glass->getExternalId() . '/' . $img->getExternalId());
                } catch (ImageFileNotFoundException $e) {
                    Log::warning($e->getMessage());
                }
            }

            $glassExportData = $this->prepareDataOutput($data->toDataPackArray());

            $zip->addFromString('glasses/' . $glass->getExternalId() . '/data.json', $glassExportData);
        }
    }

    private function dumpCalculators(int $barId, ZipArchive &$zip): void
    {
        $calculators = Calculator::with('blocks')->where('bar_id', $barId)->get();
        $calculatorExportData = [];

        /** @var Calculator $calculator */
        foreach ($calculators as $calculator) {
            $data = CalculatorExternal::fromModel($calculator);

            $calculatorExportData[] = $data->toDataPackArray();
        }

        $zip->addFromString('calculators.json', $this->prepareDataOutput($calculatorExportData));
    }

    private function dumpBaseData(int $barId, ZipArchive &$zip): void
    {
        $baseDataFiles = [
            'base_methods' => DB::table('cocktail_methods')->select('name', 'dilution_percentage')->where('bar_id', $barId)->get()->toArray(),
            'base_utensils' => DB::table('utensils')->select('name', 'description')->where('bar_id', $barId)->get()->toArray(),
            'base_price_categories' => DB::table('price_categories')->select('name', 'currency', 'description')->where('bar_id', $barId)->get()->toArray(),
        ];

        $baseDataFiles['bar_shelf'] = BarIngredient::where('bar_id', $barId)->with('ingredient')->get()->map(fn ($bi) => $bi->ingredient->getExternalId())->toArray();

        foreach ($baseDataFiles as $file => $data) {
            $exportData = $this->prepareDataOutput($data);

            $zip->addFromString($file . '.json', $exportData);
        }
    }

    private function prepareDataOutput(mixed $data): string
    {
        if ($data = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) {
            return $data;
        }

        return '';
    }

    private function addImage(ZipArchive $zip, \Kami\Cocktail\Models\Image $image, string $archivePath): void
    {
        $temporaryPath = $this->imageStorage->materialize($image);
        $this->temporaryImagePaths[] = $temporaryPath;
        $zip->addFile($this->imageStorage->temporaryPath($temporaryPath), $archivePath);
    }
}
