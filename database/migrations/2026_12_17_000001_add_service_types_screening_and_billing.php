<?php

use App\Support\ClinicHours;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_active_slot_unique');
            $table->string('service_type', 32)->default('outpatient')->index();
            $table->string('slot_window', 20)->nullable()->index();
            $table->index(['appointment_date', 'slot_window', 'appointment_status'], 'appointments_date_window_status_idx');
        });

        DB::table('appointments')
            ->select(['id', 'appointment_time'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $window = ClinicHours::windowForTime((string) $row->appointment_time);
                    if ($window !== null) {
                        DB::table('appointments')
                            ->where('id', $row->id)
                            ->update(['slot_window' => $window]);
                    }
                }
            });

        Schema::create('appointment_screenings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('temperature_c', 4, 1)->nullable();
            $table->timestamp('temperature_recorded_at')->nullable();
            $table->smallInteger('bp_systolic')->nullable();
            $table->smallInteger('bp_diastolic')->nullable();
            $table->smallInteger('pulse_bpm')->nullable();
            $table->string('bp_notes', 255)->nullable();
            $table->timestamp('bp_recorded_at')->nullable();
            $table->string('urine_result', 80)->nullable();
            $table->string('urine_notes', 255)->nullable();
            $table->timestamp('urine_recorded_at')->nullable();
            $table->string('eyes_left', 40)->nullable();
            $table->string('eyes_right', 40)->nullable();
            $table->string('eyes_notes', 255)->nullable();
            $table->timestamp('eyes_recorded_at')->nullable();
            $table->string('colour_blindness_result', 80)->nullable();
            $table->string('colour_blindness_notes', 255)->nullable();
            $table->timestamp('colour_blindness_recorded_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('medical_records', function (Blueprint $table) {
            $table->decimal('consultation_fee', 8, 2)->nullable();
            $table->json('medicine_items')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamp('medicine_dispensed_at')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public."appointment_screenings" ENABLE ROW LEVEL SECURITY');
            $apiRolesExist = DB::table('pg_roles')
                ->whereIn('rolname', ['anon', 'authenticated'])
                ->count() === 2;
            if ($apiRolesExist) {
                DB::statement('REVOKE ALL PRIVILEGES ON TABLE public."appointment_screenings" FROM anon, authenticated');
            }
        }
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropColumn(['consultation_fee', 'medicine_items', 'follow_up_date', 'medicine_dispensed_at']);
        });

        Schema::dropIfExists('appointment_screenings');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex('appointments_date_window_status_idx');
            $table->dropIndex(['slot_window']);
            $table->dropIndex(['service_type']);
            $table->dropColumn(['service_type', 'slot_window']);
            $table->unique('active_slot_key', 'appointments_active_slot_unique');
        });
    }
};
