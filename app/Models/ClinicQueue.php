<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use App\Support\ClinicCodes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicQueue extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    // Clinic queue table: stores queue number, room, and waiting/called/completed status.
    protected $fillable = [
        'appointment_id',
        'queue_number',
        'queue_status',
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

    protected static function booted(): void
    {
        static::saving(function (ClinicQueue $queue) {
            if (! $queue->queue_number || ! $queue->appointment_id) {
                return;
            }

            $serviceType = $queue->relationLoaded('appointment')
                ? ($queue->appointment?->service_type ?? 'outpatient')
                : (Appointment::whereKey($queue->appointment_id)->value('service_type') ?? 'outpatient');

            $queue->queue_number = ClinicCodes::formatQueueNumber($queue->queue_number, $serviceType);
        });
    }

    public function appointment()
    {
        // Queue appointment: queue belongs to one patient appointment.
        return $this->belongsTo(Appointment::class);
    }
}
