<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Covering indexes for foreign key columns across core clinic tables.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private array $indexes = [
        ['appointment_screenings', 'recorded_by', 'appointment_screenings_recorded_by_index'],
        ['appointments', 'doctor_id', 'appointments_doctor_id_index'],
        ['appointments', 'patient_id', 'appointments_patient_id_index'],
        ['clinic_expenses', 'recorded_by', 'clinic_expenses_recorded_by_index'],
        ['clinic_feedbacks', 'user_id', 'clinic_feedbacks_user_id_index'],
        ['clinic_notifications', 'user_id', 'clinic_notifications_user_id_index'],
        ['identity_reviews', 'reviewer_id', 'identity_reviews_reviewer_id_index'],
        ['iot_stations', 'appointment_id', 'iot_stations_appointment_id_index'],
        ['medical_records', 'doctor_id', 'medical_records_doctor_id_index'],
        ['medical_records', 'patient_id', 'medical_records_patient_id_index'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$tableName, $column, $indexName]) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, $column) || Schema::hasIndex($tableName, $indexName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($column, $indexName): void {
                $table->index($column, $indexName);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as [$tableName, $column, $indexName]) {
            if (! Schema::hasTable($tableName) || ! Schema::hasIndex($tableName, $indexName)) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->dropIndex($indexName);
            });
        }
    }
};
