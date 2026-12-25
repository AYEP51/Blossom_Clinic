<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicFeedback extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    protected $table = 'clinic_feedbacks';

    protected $fillable = [
        'user_id',
        'reviewer_name',
        'visit_type',
        'rating',
        'comment',
    ];

    protected $casts = [
        'rating' => 'float',
    ];

    public function visitLabel(): string
    {
        return match ($this->visit_type) {
            'outpatient' => 'Outpatient',
            'medical_checkup' => 'Medical Checkup',
            default => 'Clinic Patient',
        };
    }

    public function formattedRating(): string
    {
        return number_format((float) $this->rating, 1);
    }

    public function starIcons(): string
    {
        $rating = (float) $this->rating;
        $full = (int) floor($rating);
        $hasHalf = ($rating - $full) >= 0.25;
        $empty = max(0, 5 - $full - ($hasHalf ? 1 : 0));

        return str_repeat('★', $full) . ($hasHalf ? '⯨' : '') . str_repeat('☆', $empty);
    }
}
