<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE appointments DROP FOREIGN KEY appointments_doctor_id_foreign');
            DB::statement('ALTER TABLE appointments MODIFY doctor_id BIGINT UNSIGNED NULL');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_doctor_id_foreign FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            $fallbackDoctorId = DB::table('doctors')->orderBy('id')->value('id');

            if ($fallbackDoctorId) {
                DB::table('appointments')->whereNull('doctor_id')->update(['doctor_id' => $fallbackDoctorId]);
            }

            DB::statement('ALTER TABLE appointments DROP FOREIGN KEY appointments_doctor_id_foreign');
            DB::statement('ALTER TABLE appointments MODIFY doctor_id BIGINT UNSIGNED NOT NULL');
            DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_doctor_id_foreign FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE');
        }
    }
};
