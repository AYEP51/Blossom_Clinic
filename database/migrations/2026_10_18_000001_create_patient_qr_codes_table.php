<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('qr_code', 42)->unique();
            $table->string('status', 24)->default('pending_payment');
            $table->timestamp('scanned_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->index(['patient_id', 'created_at']);
        });

        // Preserve existing booking passes before removing their old queue-table column.
        DB::table('clinic_queues')
            ->join('appointments', 'appointments.id', '=', 'clinic_queues.appointment_id')
            ->leftJoin('payments', 'payments.appointment_id', '=', 'appointments.id')
            ->select([
                'appointments.patient_id',
                'appointments.id as appointment_id',
                'appointments.appointment_status',
                'payments.payment_status',
                'clinic_queues.qr_code',
                'clinic_queues.queue_status',
                'clinic_queues.check_in_time',
                'clinic_queues.created_at as qr_created_at',
                'clinic_queues.updated_at as qr_updated_at',
            ])
            ->orderBy('clinic_queues.id')
            ->get()
            ->each(function ($row) {
                $isRevoked = $row->appointment_status === 'cancelled'
                    || in_array($row->payment_status, ['cancelled', 'failed', 'expired'], true);
                $isCheckedIn = in_array($row->queue_status, ['waiting', 'called', 'in_consultation', 'completed'], true);

                DB::table('patient_qr_codes')->insert([
                    'patient_id' => $row->patient_id,
                    'appointment_id' => $row->appointment_id,
                    'qr_code' => $row->qr_code,
                    'status' => $isRevoked ? 'revoked' : ($isCheckedIn ? 'checked_in' : ($row->payment_status === 'paid' ? 'active' : 'pending_payment')),
                    'scanned_at' => $isCheckedIn ? $row->check_in_time : null,
                    'revoked_at' => $isRevoked ? now() : null,
                    'created_at' => $row->qr_created_at ?? now(),
                    'updated_at' => $row->qr_updated_at ?? now(),
                ]);
            });

        Schema::table('clinic_queues', function (Blueprint $table) {
            $table->dropUnique('clinic_queues_qr_code_unique');
            $table->dropColumn('qr_code');
        });
    }

    public function down(): void
    {
        Schema::table('clinic_queues', function (Blueprint $table) {
            $table->string('qr_code', 42)->nullable()->unique();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('
                UPDATE clinic_queues AS queue
                SET qr_code = pass.qr_code
                FROM patient_qr_codes AS pass
                WHERE pass.appointment_id = queue.appointment_id
            ');
        } else {
            DB::table('clinic_queues')
                ->join('patient_qr_codes', 'patient_qr_codes.appointment_id', '=', 'clinic_queues.appointment_id')
                ->update(['clinic_queues.qr_code' => DB::raw('patient_qr_codes.qr_code')]);
        }

        Schema::dropIfExists('patient_qr_codes');
    }
};
