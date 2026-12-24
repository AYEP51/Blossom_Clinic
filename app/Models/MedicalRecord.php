<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MedicalRecord extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    // Medical record table: stores diagnosis, treatment, medicine, and follow-up details.
    protected $fillable = [
        'appointment_id',
        'patient_id',
        'doctor_id',
        'diagnosis',
        'treatment',
        'medicine',
        'medicine_items',
        'consultation_fee',
        'notes',
        'prescription_record',
        'follow_up_at',
        'follow_up_date',
        'medicine_dispensed_at',
        'record_date',
    ];

    protected $casts = [
        'medicine_items' => 'array',
        'consultation_fee' => 'decimal:2',
        'follow_up_at' => 'datetime',
        'follow_up_date' => 'date',
        'medicine_dispensed_at' => 'datetime',
        'record_date' => 'date',
    ];

    public function appointment()
    {
        // Medical record appointment: report belongs to one completed appointment.
        return $this->belongsTo(Appointment::class);
    }

    public function patient()
    {
        // Medical record patient: report belongs to one patient.
        return $this->belongsTo(Patient::class);
    }

    public function doctor()
    {
        // Medical record doctor: report is written by one doctor.
        return $this->belongsTo(Doctor::class);
    }
}
