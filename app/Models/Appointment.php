<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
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
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class)->withDefault([
            'doctor_name' => 'Assigned by queue',
            'specialization' => 'Available clinic doctor',
            'room' => 'Pending room',
        ]);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function queue()
    {
        return $this->hasOne(ClinicQueue::class);
    }

    public function medicalRecord()
    {
        return $this->hasOne(MedicalRecord::class);
    }
}
