<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        foreach (['ingredients', 'cocktails'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->string('catalog_id')->nullable();
                $table->unique(['bar_id', 'catalog_id']);
                $table->json('zh')->nullable();
                $table->json('knowledge_overrides')->nullable();
                $table->text('search_terms')->nullable();
            });
        }

        Schema::table('cocktails', function (Blueprint $table): void {
            $table->unsignedTinyInteger('difficulty')->nullable();
            $table->index(['bar_id', 'difficulty']);
            $table->json('preparation')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cocktails', function (Blueprint $table): void {
            $table->dropIndex(['bar_id', 'difficulty']);
            $table->dropColumn(['difficulty', 'preparation']);
        });

        foreach (['ingredients', 'cocktails'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropUnique(['bar_id', 'catalog_id']);
                $table->dropColumn(['catalog_id', 'zh', 'knowledge_overrides', 'search_terms']);
            });
        }
    }
};
