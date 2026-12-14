<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->json('crops')->nullable();
            $table->json('draft')->nullable();
            $table->string('original_path')->nullable();
            $table->boolean('pending')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('gallery_images', function (Blueprint $table) {
            $table->dropColumn(['crops', 'draft', 'original_path', 'pending']);
        });
    }
};
