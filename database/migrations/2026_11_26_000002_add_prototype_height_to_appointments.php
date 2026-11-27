<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            // Object-demo readings are separate from clinical height, weight and BMI.
            $table->decimal('prototype_object_height_cm', 5, 1)->nullable();
            $table->decimal('prototype_demo_height_cm', 5, 1)->nullable();
            $table->timestamp('prototype_recorded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn([
            'prototype_object_height_cm', 'prototype_demo_height_cm', 'prototype_recorded_at',
        ]));
    }
};
