<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('iot_stations', function (Blueprint $table) {
            $table->boolean('height_calibrated')->default(false);
            $table->boolean('weight_connected')->default(false);
            $table->boolean('weight_calibrated')->default(false);
            $table->decimal('live_height_cm', 5, 1)->nullable();
            $table->decimal('live_weight_kg', 5, 1)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('iot_stations', fn (Blueprint $table) => $table->dropColumn([
            'height_calibrated', 'weight_connected', 'weight_calibrated',
            'live_height_cm', 'live_weight_kg',
        ]));
    }
};
