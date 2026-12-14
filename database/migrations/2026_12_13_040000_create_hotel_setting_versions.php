<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_setting_versions', function (Blueprint $table) {
            $table->id();
            $table->string('section', 32);
            $table->string('author')->nullable();
            $table->json('snapshot');
            $table->unsignedBigInteger('restored_from')->nullable();
            $table->timestamp('created_at');
            $table->index(['section', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_setting_versions');
    }
};
