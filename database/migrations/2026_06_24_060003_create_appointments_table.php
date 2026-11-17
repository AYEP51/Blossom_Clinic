<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            // SQLite cannot relax this foreign key in a later ALTER TABLE.
            $doctor = $table->foreignId('doctor_id');
            if (DB::getDriverName() === 'sqlite') {
                $doctor->nullable();
            }
            $doctor->constrained()->cascadeOnDelete();
            $table->date('appointment_date');
            $table->time('appointment_time');
            $table->json('symptom_details')->nullable();
            $table->string('reason')->nullable();
            $table->enum('appointment_status', [
                'booked',
                'payment_required',
                'paid',
                'awaiting_qr_scan',
                'waiting',
                'in_consultation',
                'completed',
                'cancelled',
            ])->default('payment_required');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
