<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    // Patient information table: stores personal details used for booking and reports.
    protected $fillable = [
        'user_id',
        'patient_name',
        'ic_number',
        'phone_number',
        'email',
        'gender',
        'date_of_birth',
        'address',
        'avatar',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function appointments()
    {
        // Patient appointments: one patient can have many booking records.
        return $this->hasMany(Appointment::class);
    }

    public function qrCodes()
    {
        return $this->hasMany(PatientQrCode::class);
    }

    public function medicalRecords()
    {
        // Patient medical records: one patient can have many consultation reports.
        return $this->hasMany(MedicalRecord::class);
    }
}
