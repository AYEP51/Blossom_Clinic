<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('iot_stations', function (Blueprint $table) {
            $table->boolean('height_prototype_mode')->default(false);
            $table->boolean('qr_visible')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('iot_stations', fn (Blueprint $table) => $table->dropColumn(['height_prototype_mode', 'qr_visible']));
    }
};
