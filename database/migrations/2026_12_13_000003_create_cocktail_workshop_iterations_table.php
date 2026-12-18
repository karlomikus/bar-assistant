<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cocktail_workshop_iterations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cocktail_workshop_id')->constrained()->onDelete('cascade');
            $table->unsignedInteger('version');
            $table->foreignId('cocktail_method_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('glass_id')->nullable()->constrained()->nullOnDelete();
            $table->float('abv')->nullable();
            $table->float('volume_ml')->nullable();
            $table->decimal('rating', 2, 1)->nullable();
            $table->text('tasting_notes')->nullable();
            $table->json('ingredients_snapshot');
            $table->timestamps();

            $table->unique(['cocktail_workshop_id', 'version']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cocktail_workshop_iterations');
    }
};
