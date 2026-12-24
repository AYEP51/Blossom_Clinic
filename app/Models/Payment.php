<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    // Payment table: stores amount, method, gateway reference, and payment status.
    protected $fillable = [
        'appointment_id',
        'payment_amount',
        'payment_method',
        'gateway_provider',
        'gateway_reference',
        'checkout_url',
        'payment_status',
        'payment_date',
        'expires_at',
        'cancelled_at',
    ];

    protected $casts = [
        'payment_amount' => 'decimal:2',
        'payment_date' => 'datetime',
        'expires_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function appointment()
    {
        // Payment appointment: each payment belongs to one appointment.
        return $this->belongsTo(Appointment::class);
    }
}
