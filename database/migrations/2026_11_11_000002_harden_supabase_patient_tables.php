<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const TABLES = [
        'users',
        'password_reset_tokens',
        'failed_jobs',
        'personal_access_tokens',
        'admin_profiles',
        'patients',
        'doctors',
        'clinic_expenses',
        'clinic_notifications',
        'identity_reviews',
        'appointments',
        'payments',
        'clinic_queues',
        'medical_records',
        'patient_qr_codes',
        'iot_stations',
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $apiRolesExist = DB::table('pg_roles')
            ->whereIn('rolname', ['anon', 'authenticated'])
            ->count() === 2;

        foreach (self::TABLES as $table) {
            DB::statement("ALTER TABLE public.\"{$table}\" ENABLE ROW LEVEL SECURITY");

            if ($apiRolesExist) {
                DB::statement("REVOKE ALL PRIVILEGES ON TABLE public.\"{$table}\" FROM anon, authenticated");
            }
        }
    }

    public function down(): void
    {
        // Do not weaken patient-data access during a rollback.
    }
};
