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
        Schema::create('cocktail_workshop_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cocktail_workshop_id')->constrained()->onDelete('cascade');
            $table->foreignId('ingredient_id')->nullable()->constrained()->onDelete('cascade');
            $table->float('amount')->default(0);
            $table->string('units')->default('ml');
            $table->integer('sort')->default(0);
            $table->boolean('optional')->default(false);
            $table->string('note')->nullable();

            $table->index(['cocktail_workshop_id', 'sort']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cocktail_workshop_ingredients');
    }
};
