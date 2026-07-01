<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicQueue extends Model
{
    use HasFactory;

    // Clinic queue table: stores queue number, room, and waiting/called/completed status.
    protected $fillable = [
        'appointment_id',
        'queue_number',
        'queue_status',
        'qr_code',
        'check_in_time',
        'called_at',
        'completed_at',
        'room',
    ];

    protected $casts = [
        'check_in_time' => 'datetime',
        'called_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function appointment()
    {
        // Queue appointment: queue belongs to one patient appointment.
        return $this->belongsTo(Appointment::class);
    }
}
