<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasEncryptedRouteKey;

    // User login table: stores email, password, and role for patient/doctor/admin.
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'display_name',
        'ic_number',
        'phone_number',
        'gender',
        'date_of_birth',
        'address',
        'email',
        'email_verified_at',
        'google_id',
        'role',
        'avatar',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'date_of_birth' => 'date',
        'password' => 'hashed',
    ];

    public function patient()
    {
        // Patient relationship: connects user login to patient information.
        return $this->hasOne(Patient::class);
    }

    public function doctor()
    {
        // Doctor relationship: connects user login to doctor information.
        return $this->hasOne(Doctor::class);
    }

    public function preferredDisplayName(): string
    {
        if (filled($this->display_name)) {
            return trim((string) $this->display_name);
        }

        return $this->patient?->patient_name
            ?? $this->doctor?->doctor_name
            ?? $this->adminProfile?->admin_name
            ?? $this->name;
    }

    public function adminProfile()
    {
        // Admin relationship: connects user login to admin profile information.
        return $this->hasOne(AdminProfile::class);
    }
}
