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
        Schema::create('cocktail_workshops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bar_id')->constrained()->onDelete('cascade');
            $table->foreignId('bar_membership_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->text('notes')->nullable();
            $table->foreignId('cocktail_method_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('glass_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_cocktail_id')->nullable()->constrained('cocktails')->nullOnDelete();
            $table->foreignId('promoted_cocktail_id')->nullable()->constrained('cocktails')->nullOnDelete();
            $table->string('template_key')->nullable();
            $table->timestamps();

            $table->index(['bar_id', 'bar_membership_id', 'updated_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cocktail_workshops');
    }
};
