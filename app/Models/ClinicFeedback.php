<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicFeedback extends Model
{
    use HasFactory;

    protected $table = 'clinic_feedbacks';

    protected $fillable = [
        'user_id',
        'reviewer_name',
        'visit_type',
        'rating',
        'comment',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function visitLabel(): string
    {
        return match ($this->visit_type) {
            'outpatient' => 'Outpatient',
            'medical_checkup' => 'Medical Checkup',
            default => 'Clinic Patient',
        };
    }
}
