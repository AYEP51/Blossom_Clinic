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
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE appointments ALTER COLUMN doctor_id DROP NOT NULL');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'pgsql'], true)) {
            $fallbackDoctorId = DB::table('doctors')->orderBy('id')->value('id');

            if ($fallbackDoctorId) {
                DB::table('appointments')->whereNull('doctor_id')->update(['doctor_id' => $fallbackDoctorId]);
            }

            if (DB::getDriverName() === 'mysql') {
                DB::statement('ALTER TABLE appointments DROP FOREIGN KEY appointments_doctor_id_foreign');
                DB::statement('ALTER TABLE appointments MODIFY doctor_id BIGINT UNSIGNED NOT NULL');
                DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_doctor_id_foreign FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE');
            } else {
                DB::statement('ALTER TABLE appointments ALTER COLUMN doctor_id SET NOT NULL');
            }
        }
    }
};
