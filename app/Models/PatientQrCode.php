<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PatientQrCode extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    protected $fillable = [
        'patient_id',
        'appointment_id',
        'qr_code',
        'status',
        'scanned_at',
        'revoked_at',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
