<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentScreening extends Model
{
    use HasFactory;

    protected $fillable = [
        'appointment_id',
        'temperature_c',
        'temperature_recorded_at',
        'bp_systolic',
        'bp_diastolic',
        'pulse_bpm',
        'bp_notes',
        'bp_recorded_at',
        'urine_result',
        'urine_notes',
        'urine_recorded_at',
        'eyes_left',
        'eyes_right',
        'eyes_notes',
        'eyes_recorded_at',
        'colour_blindness_result',
        'colour_blindness_notes',
        'colour_blindness_recorded_at',
        'recorded_by',
    ];

    protected $casts = [
        'temperature_c' => 'decimal:1',
        'temperature_recorded_at' => 'datetime',
        'bp_recorded_at' => 'datetime',
        'urine_recorded_at' => 'datetime',
        'eyes_recorded_at' => 'datetime',
        'colour_blindness_recorded_at' => 'datetime',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function hasTemperature(): bool
    {
        return $this->temperature_recorded_at !== null || $this->temperature_c !== null;
    }

    public function hasBloodPressure(): bool
    {
        return $this->bp_recorded_at !== null;
    }

    public function hasUrineTest(): bool
    {
        return $this->urine_recorded_at !== null;
    }

    public function hasEyesTest(): bool
    {
        return $this->eyes_recorded_at !== null;
    }

    public function hasColourBlindnessTest(): bool
    {
        return $this->colour_blindness_recorded_at !== null;
    }

    public function completedCount(): int
    {
        return (int) $this->hasTemperature()
            + (int) $this->hasBloodPressure()
            + (int) $this->hasUrineTest()
            + (int) $this->hasEyesTest()
            + (int) $this->hasColourBlindnessTest();
    }

    /**
     * Patient-facing screening summary: exposes temperature reading and completion
     * checkmarks only, withholding BP, urine, eyes, and colour blindness details.
     */
    public function patientSafeSummary(): array
    {
        return [
            'temperature_c' => $this->temperature_c !== null ? (float) $this->temperature_c : null,
            'temperature_done' => $this->hasTemperature(),
            'bp_done' => $this->hasBloodPressure(),
            'urine_done' => $this->hasUrineTest(),
            'eyes_done' => $this->hasEyesTest(),
            'colour_blindness_done' => $this->hasColourBlindnessTest(),
            'completed_count' => $this->completedCount(),
            'total_count' => 5,
        ];
    }

    /**
     * Full clinical screening payload for staff, doctor, and admin interfaces.
     */
    public function clinicalSummary(): array
    {
        return [
            'temperature_c' => $this->temperature_c !== null ? (float) $this->temperature_c : null,
            'temperature_done' => $this->hasTemperature(),
            'temperature_recorded_at' => $this->temperature_recorded_at?->toIso8601String(),
            'bp_systolic' => $this->bp_systolic,
            'bp_diastolic' => $this->bp_diastolic,
            'pulse_bpm' => $this->pulse_bpm,
            'bp_notes' => $this->bp_notes,
            'bp_done' => $this->hasBloodPressure(),
            'bp_recorded_at' => $this->bp_recorded_at?->toIso8601String(),
            'urine_result' => $this->urine_result,
            'urine_notes' => $this->urine_notes,
            'urine_done' => $this->hasUrineTest(),
            'urine_recorded_at' => $this->urine_recorded_at?->toIso8601String(),
            'eyes_left' => $this->eyes_left,
            'eyes_right' => $this->eyes_right,
            'eyes_notes' => $this->eyes_notes,
            'eyes_done' => $this->hasEyesTest(),
            'eyes_recorded_at' => $this->eyes_recorded_at?->toIso8601String(),
            'colour_blindness_result' => $this->colour_blindness_result,
            'colour_blindness_notes' => $this->colour_blindness_notes,
            'colour_blindness_done' => $this->hasColourBlindnessTest(),
            'colour_blindness_recorded_at' => $this->colour_blindness_recorded_at?->toIso8601String(),
            'completed_count' => $this->completedCount(),
            'total_count' => 5,
        ];
    }
}
