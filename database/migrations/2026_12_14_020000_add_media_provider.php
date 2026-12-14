<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_stores', fn (Blueprint $table) => $table->string('provider', 16)->default('r2'));
        // Previous versions selected only the newest row, even if older rows remained enabled.
        $latest = DB::table('media_stores')->max('id');
        if ($latest) {
            DB::table('media_stores')->where('id', '<', $latest)->update(['enabled' => false]);
        }
    }

    public function down(): void
    {
        if (DB::table('media_stores')->where('provider', 'dropbox')->exists()) {
            throw new RuntimeException('Dropbox media still references this schema.');
        }
        Schema::table('media_stores', fn (Blueprint $table) => $table->dropColumn('provider'));
    }
};
