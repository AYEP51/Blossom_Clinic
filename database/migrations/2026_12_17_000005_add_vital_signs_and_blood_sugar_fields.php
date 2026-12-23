<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table): void {
            if (! Schema::hasColumn('appointment_screenings', 'spo2_percent')) {
                $table->unsignedSmallInteger('spo2_percent')->nullable()->after('bp_diastolic');
            }
            if (! Schema::hasColumn('appointment_screenings', 'heart_rate_bpm')) {
                $table->unsignedSmallInteger('heart_rate_bpm')->nullable()->after('spo2_percent');
            }
            if (! Schema::hasColumn('appointment_screenings', 'pain_score')) {
                $table->unsignedTinyInteger('pain_score')->nullable()->after('pulse_bpm');
            }
            if (! Schema::hasColumn('appointment_screenings', 'blood_sugar_result')) {
                $table->string('blood_sugar_result', 120)->nullable()->after('blood_fbc_result');
            }
        });
    }

    public function down(): void
    {
        Schema::table('appointment_screenings', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('appointment_screenings', 'spo2_percent') ? 'spo2_percent' : null,
                Schema::hasColumn('appointment_screenings', 'heart_rate_bpm') ? 'heart_rate_bpm' : null,
                Schema::hasColumn('appointment_screenings', 'pain_score') ? 'pain_score' : null,
                Schema::hasColumn('appointment_screenings', 'blood_sugar_result') ? 'blood_sugar_result' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
