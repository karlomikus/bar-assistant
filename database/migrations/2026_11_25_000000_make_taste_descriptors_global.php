<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        $links = DB::table('ingredient_review_taste_descriptor')
            ->join('taste_descriptors', 'taste_descriptors.id', '=', 'ingredient_review_taste_descriptor.taste_descriptor_id')
            ->select([
                'ingredient_review_taste_descriptor.ingredient_review_id',
                'taste_descriptors.normalized_name',
            ])
            ->get();

        Schema::drop('ingredient_review_taste_descriptor');
        Schema::drop('taste_descriptors');

        Schema::create('taste_descriptors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('normalized_name')->unique();
            $table->timestamps();
        });

        $now = now();

        /**
         * Base taste descriptors. Inlined because resources/data is gitignored
         * (it is part of the local ingredient data pack) and must not be a
         * runtime dependency for migrations.
         *
         * @var array<int, array{name: string, normalized_name: string}> $descriptors
         */
        $descriptors = [
            ['name' => "Bitter", 'normalized_name' => "bitter"],
            ['name' => "Hoppy", 'normalized_name' => "hoppy"],
            ['name' => "Malty", 'normalized_name' => "malty"],
            ['name' => "Sweet", 'normalized_name' => "sweet"],
            ['name' => "Dry", 'normalized_name' => "dry"],
            ['name' => "Sour", 'normalized_name' => "sour"],
            ['name' => "Fruity", 'normalized_name' => "fruity"],
            ['name' => "Spicy", 'normalized_name' => "spicy"],
            ['name' => "Smoky", 'normalized_name' => "smoky"],
            ['name' => "Balanced", 'normalized_name' => "balanced"],
            ['name' => "Simple", 'normalized_name' => "simple"],
            ['name' => "Complex", 'normalized_name' => "complex"],
            ['name' => "Citrusy", 'normalized_name' => "citrusy"],
            ['name' => "Tropical", 'normalized_name' => "tropical"],
            ['name' => "Piney", 'normalized_name' => "piney"],
            ['name' => "Herbaceous", 'normalized_name' => "herbaceous"],
            ['name' => "Floral", 'normalized_name' => "floral"],
            ['name' => "Herbal", 'normalized_name' => "herbal"],
            ['name' => "Earthy", 'normalized_name' => "earthy"],
            ['name' => "Cereal", 'normalized_name' => "cereal"],
            ['name' => "Grainy", 'normalized_name' => "grainy"],
            ['name' => "Toasty", 'normalized_name' => "toasty"],
            ['name' => "Roasty", 'normalized_name' => "roasty"],
            ['name' => "Nutty", 'normalized_name' => "nutty"],
            ['name' => "Caramel", 'normalized_name' => "caramel"],
            ['name' => "Chocolatey", 'normalized_name' => "chocolatey"],
            ['name' => "Coffee", 'normalized_name' => "coffee"],
            ['name' => "Vanilla", 'normalized_name' => "vanilla"],
            ['name' => "Woody", 'normalized_name' => "woody"],
            ['name' => "Yeasty", 'normalized_name' => "yeasty"],
            ['name' => "Clove", 'normalized_name' => "clove"],
            ['name' => "Bubblegum", 'normalized_name' => "bubblegum"],
            ['name' => "Funky", 'normalized_name' => "funky"],
            ['name' => "Peppery", 'normalized_name' => "peppery"],
            ['name' => "Light body", 'normalized_name' => "light body"],
            ['name' => "Medium body", 'normalized_name' => "medium body"],
            ['name' => "Full body", 'normalized_name' => "full body"],
            ['name' => "Crisp", 'normalized_name' => "crisp"],
            ['name' => "Refreshing", 'normalized_name' => "refreshing"],
            ['name' => "Smooth", 'normalized_name' => "smooth"],
            ['name' => "Creamy", 'normalized_name' => "creamy"],
            ['name' => "Chewy", 'normalized_name' => "chewy"],
            ['name' => "Fizzy", 'normalized_name' => "fizzy"],
            ['name' => "Clean finish", 'normalized_name' => "clean finish"],
            ['name' => "Lingering finish", 'normalized_name' => "lingering finish"],
            ['name' => "Warming", 'normalized_name' => "warming"],
            ['name' => "Astringent", 'normalized_name' => "astringent"],
            ['name' => "Buttery", 'normalized_name' => "buttery"],
            ['name' => "Metallic", 'normalized_name' => "metallic"],
            ['name' => "Vegetal", 'normalized_name' => "vegetal"],
            ['name' => "Medicinal", 'normalized_name' => "medicinal"],
        ];

        DB::table('taste_descriptors')->insert(array_map(
            fn (array $descriptor): array => [
                'name' => $descriptor['name'],
                'normalized_name' => $descriptor['normalized_name'],
                'created_at' => $now,
                'updated_at' => null,
            ],
            $descriptors,
        ));

        Schema::create('ingredient_review_taste_descriptor', function (Blueprint $table) {
            $table->foreignId('ingredient_review_id')->constrained()->onDelete('cascade');
            $table->foreignId('taste_descriptor_id')->constrained()->onDelete('cascade');

            $table->unique(['ingredient_review_id', 'taste_descriptor_id']);
        });

        $descriptorIds = DB::table('taste_descriptors')
            ->pluck('id', 'normalized_name');

        $restoredLinks = $links
            ->map(function (object $link) use ($descriptorIds): ?array {
                if (!is_string($link->normalized_name) || !is_numeric($link->ingredient_review_id)) {
                    return null;
                }

                $descriptorId = $descriptorIds->get($link->normalized_name);
                if (!is_numeric($descriptorId)) {
                    return null;
                }

                return [
                    'ingredient_review_id' => (int) $link->ingredient_review_id,
                    'taste_descriptor_id' => (int) $descriptorId,
                ];
            })
            ->filter()
            ->unique(fn (array $link): string => $link['ingredient_review_id'] . ':' . $link['taste_descriptor_id'])
            ->values()
            ->all();

        if ($restoredLinks !== []) {
            DB::table('ingredient_review_taste_descriptor')->insert($restoredLinks);
        }
    }

    public function down(): void
    {
        Schema::drop('ingredient_review_taste_descriptor');
        Schema::drop('taste_descriptors');
    }
};
