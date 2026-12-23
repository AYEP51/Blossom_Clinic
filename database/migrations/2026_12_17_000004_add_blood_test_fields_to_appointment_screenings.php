<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table) {
            if (! Schema::hasColumn('appointment_screenings', 'blood_fbc_result')) {
                $table->string('blood_fbc_result', 120)->nullable()->after('temperature_recorded_at');
            }
            if (! Schema::hasColumn('appointment_screenings', 'blood_lipid_result')) {
                $table->string('blood_lipid_result', 120)->nullable()->after('blood_fbc_result');
            }
            if (! Schema::hasColumn('appointment_screenings', 'blood_test_notes')) {
                $table->string('blood_test_notes', 255)->nullable()->after('blood_lipid_result');
            }
            if (! Schema::hasColumn('appointment_screenings', 'blood_test_recorded_at')) {
                $table->timestamp('blood_test_recorded_at')->nullable()->after('blood_test_notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table) {
            foreach (['blood_test_recorded_at', 'blood_test_notes', 'blood_lipid_result', 'blood_fbc_result'] as $col) {
                if (Schema::hasColumn('appointment_screenings', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
