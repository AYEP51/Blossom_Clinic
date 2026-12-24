<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table) {
            $table->string('temperature_status', 20)->nullable()->after('temperature_recorded_at');
            $table->string('vital_signs_status', 20)->nullable()->after('bp_recorded_at');
            $table->string('blood_test_status', 20)->nullable()->after('blood_test_recorded_at');
            $table->string('urine_test_status', 20)->nullable()->after('urine_recorded_at');
            $table->string('eyes_test_status', 20)->nullable()->after('eyes_recorded_at');
            $table->string('colour_blindness_status', 20)->nullable()->after('colour_blindness_recorded_at');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table) {
            $table->dropColumn([
                'temperature_status',
                'vital_signs_status',
                'blood_test_status',
                'urine_test_status',
                'eyes_test_status',
                'colour_blindness_status',
            ]);
        });
    }
};
