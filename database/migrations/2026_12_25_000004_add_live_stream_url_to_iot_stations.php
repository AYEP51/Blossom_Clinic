<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('iot_stations', 'live_stream_url')) {
            Schema::table('iot_stations', function (Blueprint $table) {
                $table->string('live_stream_url', 512)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('iot_stations', 'live_stream_url')) {
            Schema::table('iot_stations', function (Blueprint $table) {
                $table->dropColumn('live_stream_url');
            });
        }
    }
};
