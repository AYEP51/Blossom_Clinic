<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('
                DELETE FROM appointments AS duplicate_appointments
                USING appointments AS first_appointments
                WHERE duplicate_appointments.appointment_date = first_appointments.appointment_date
                    AND duplicate_appointments.appointment_time = first_appointments.appointment_time
                    AND duplicate_appointments.id > first_appointments.id
            ');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('
                DELETE FROM appointments
                WHERE id NOT IN (
                    SELECT MIN(id) FROM appointments
                    GROUP BY appointment_date, appointment_time
                )
            ');
        } else {
            DB::statement('
                DELETE duplicate_appointments
                FROM appointments duplicate_appointments
                INNER JOIN appointments first_appointments
                    ON duplicate_appointments.appointment_date = first_appointments.appointment_date
                    AND duplicate_appointments.appointment_time = first_appointments.appointment_time
                    AND duplicate_appointments.id > first_appointments.id
            ');
        }

        Schema::table('appointments', function (Blueprint $table) {
            $table->unique(['appointment_date', 'appointment_time'], 'appointments_date_time_unique');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_date_time_unique');
        });
    }
};
