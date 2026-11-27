<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    // Appointment table: stores booking slot, symptoms, status, patient, and doctor.
    protected $fillable = [
        'height_cm', 'height_source', 'weight_kg', 'bmi', 'vitals_recorded_at', 'missed_check_in_at',
        'prototype_object_height_cm', 'prototype_demo_height_cm', 'prototype_recorded_at',
        'patient_id',
        'doctor_id',
        'appointment_date',
        'appointment_time',
        'active_slot_key',
        'symptom_details',
        'reason',
        'appointment_status',
    ];

    protected $casts = [
        'appointment_date' => 'date',
        'appointment_time' => 'datetime:H:i',
        'symptom_details' => 'array',
        'vitals_recorded_at' => 'datetime',
        'prototype_recorded_at' => 'datetime',
        'missed_check_in_at' => 'datetime',
        'bmi' => 'decimal:2',
    ];

    public function hasPrototypeHeight(): bool
    {
        return $this->height_source === 'prototype_scaled';
    }

    public function displayHeight(): string
    {
        if ($this->height_cm === null) {
            return 'Not recorded';
        }

        return $this->height_cm.' cm'.($this->hasPrototypeHeight() ? ' (prototype estimate)' : '');
    }

    public function displayBmi(): string
    {
        if ($this->bmi === null) {
            return 'Not recorded';
        }

        return $this->bmi.($this->hasPrototypeHeight() ? ' (prototype estimate)' : '');
    }

    public function careStatus(): string
    {
        if ($this->missed_check_in_at) {
            return 'Cancelled · missed check-in';
        }

        return ucwords(str_replace('_', ' ', $this->appointment_status));
    }

    public function patient()
    {
        // Appointment patient: each appointment belongs to one patient.
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        // Appointment doctor: doctor can be assigned later when queue is called.
        return $this->belongsTo(Doctor::class)->withDefault([
            'doctor_name' => 'Assigned by queue',
            'specialization' => 'Available clinic doctor',
            'room' => 'Pending room',
        ]);
    }

    public function payment()
    {
        // Appointment payment: each appointment has one payment record.
        return $this->hasOne(Payment::class);
    }

    public function queue()
    {
        // Appointment queue: each paid appointment receives one queue record.
        return $this->hasOne(ClinicQueue::class);
    }

    public function qrCode()
    {
        return $this->hasOne(PatientQrCode::class);
    }

    public function medicalRecord()
    {
        // Appointment report: completed appointment can have one medical report.
        return $this->hasOne(MedicalRecord::class);
    }
}
