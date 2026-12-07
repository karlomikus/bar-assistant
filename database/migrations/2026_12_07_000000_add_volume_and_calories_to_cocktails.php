<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class () extends Migration {
    public function up(): void
    {
        Schema::table('cocktails', function (Blueprint $table) {
            $table->decimal('volume_ml')->nullable();
            $table->integer('calories')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cocktails', function (Blueprint $table) {
            $table->dropColumn('volume_ml');
            $table->dropColumn('calories');
        });
    }
};
