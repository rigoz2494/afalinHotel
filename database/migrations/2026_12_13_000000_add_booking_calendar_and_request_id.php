<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('callback_requests', function (Blueprint $table): void {
            $table->uuid('request_id')->nullable()->unique();
        });
        Schema::table('pricing_periods', function (Blueprint $table): void {
            $table->string('starts_on', 5)->nullable();
            $table->string('ends_on', 5)->nullable();
        });
        foreach (DB::table('pricing_periods')->get() as $period) {
            if (preg_match('/^(\d{2})\.(\d{2})\s*[-–—]\s*(\d{2})\.(\d{2})$/u', $period->name, $parts)
                && checkdate((int) $parts[2], (int) $parts[1], 2000)
                && checkdate((int) $parts[4], (int) $parts[3], 2000)) {
                DB::table('pricing_periods')->where('id', $period->id)->update([
                    'starts_on' => $parts[1].'.'.$parts[2],
                    'ends_on' => $parts[3].'.'.$parts[4],
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pricing_periods', fn (Blueprint $table) => $table->dropColumn(['starts_on', 'ends_on']));
        Schema::table('callback_requests', function (Blueprint $table): void {
            $table->dropUnique(['request_id']);
            $table->dropColumn('request_id');
        });
    }
};
