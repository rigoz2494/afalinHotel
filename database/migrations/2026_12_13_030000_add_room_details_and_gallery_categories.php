<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->decimal('area_m2', 6, 2)->nullable();
            $table->string('floors', 60)->nullable();
        });
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->string('category', 24)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn(['area_m2', 'floors']));
        Schema::table('gallery_images', fn (Blueprint $table) => $table->dropColumn('category'));
    }
};
