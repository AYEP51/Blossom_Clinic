<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    // Doctor information table: stores doctor profile, specialization, and room.
    protected $fillable = [
        'user_id',
        'doctor_name',
        'ic_number',
        'specialization',
        'phone_number',
        'email',
        'gender',
        'date_of_birth',
        'address',
        'room',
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
        // Doctor appointments: shows patients assigned to this doctor.
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords()
    {
        // Doctor medical records: reports completed by this doctor.
        return $this->hasMany(MedicalRecord::class);
    }
}
