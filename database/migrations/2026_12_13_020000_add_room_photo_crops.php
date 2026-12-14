<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->json('image_crops')->nullable();
            $table->boolean('use_category_photos')->default(false);
        });
        Schema::table('room_units', function (Blueprint $table) {
            $table->json('image_crops')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['image_crops', 'use_category_photos']);
        });
        Schema::table('room_units', function (Blueprint $table) {
            $table->dropColumn('image_crops');
        });
    }
};
