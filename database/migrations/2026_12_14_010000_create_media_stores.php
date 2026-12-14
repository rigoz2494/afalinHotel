<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_stores', function (Blueprint $table) {
            $table->id();
            $table->string('account', 32);
            $table->string('bucket', 63);
            $table->string('public_url');
            $table->text('credentials');
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
        Schema::table('gallery_images', fn (Blueprint $table) => $table->unsignedBigInteger('cloud_bytes')->nullable());
    }

    public function down(): void
    {
        Schema::table('gallery_images', fn (Blueprint $table) => $table->dropColumn('cloud_bytes'));
        Schema::dropIfExists('media_stores');
    }
};
