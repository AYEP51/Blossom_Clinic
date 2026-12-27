<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminProfile extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    protected $fillable = [
        'user_id',
        'admin_name',
        'ic_number',
        'email',
        'phone_number',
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
}
