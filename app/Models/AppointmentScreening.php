<?php

namespace App\Models;

use App\Models\Concerns\HasEncryptedRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppointmentScreening extends Model
{
    use HasFactory, HasEncryptedRouteKey;

    protected $fillable = [
        'appointment_id',
        'temperature_c',
        'temperature_recorded_at',
        'temperature_status',
        'blood_fbc_result',
        'blood_sugar_result',
        'blood_lipid_result',
        'blood_test_notes',
        'blood_test_recorded_at',
        'blood_test_status',
        'bp_systolic',
        'bp_diastolic',
        'spo2_percent',
        'heart_rate_bpm',
        'pulse_bpm',
        'pain_score',
        'bp_notes',
        'bp_recorded_at',
        'vital_signs_status',
        'urine_result',
        'urine_notes',
        'urine_recorded_at',
        'urine_test_status',
        'eyes_left',
        'eyes_right',
        'eyes_notes',
        'eyes_recorded_at',
        'eyes_test_status',
        'colour_blindness_result',
        'colour_blindness_notes',
        'colour_blindness_recorded_at',
        'colour_blindness_status',
        'recorded_by',
    ];

    protected $casts = [
        'temperature_c' => 'decimal:1',
        'spo2_percent' => 'integer',
        'heart_rate_bpm' => 'integer',
        'pain_score' => 'integer',
        'temperature_recorded_at' => 'datetime',
        'blood_test_recorded_at' => 'datetime',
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

    public function hasBloodTest(): bool
    {
        return $this->blood_test_recorded_at !== null
            || filled($this->blood_fbc_result)
            || filled($this->blood_sugar_result)
            || filled($this->blood_lipid_result);
    }

    public function hasBloodPressure(): bool
    {
        return $this->bp_recorded_at !== null;
    }

    public function hasVitalSignsPanel(bool $isMedicalCheckup): bool
    {
        if (! $isMedicalCheckup) {
            return $this->hasTemperature();
        }

        return $this->hasTemperature() && $this->hasBloodPressure();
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

    public function hasEyeTestPanel(): bool
    {
        return $this->hasEyesTest() || $this->hasColourBlindnessTest();
    }

    public function hasVitalSignsComplete(bool $isMedicalCheckup): bool
    {
        if (! $isMedicalCheckup) {
            return $this->hasTemperature();
        }

        return $this->hasTemperature()
            && ($this->hasBloodTest() || $this->hasBloodPressure())
            && $this->hasUrineTest()
            && $this->hasEyesTest()
            && $this->hasColourBlindnessTest();
    }

    public function completedCount(): int
    {
        return (int) $this->hasTemperature()
            + (int) $this->hasBloodTest()
            + (int) $this->hasBloodPressure()
            + (int) $this->hasUrineTest()
            + (int) $this->hasEyesTest()
            + (int) $this->hasColourBlindnessTest();
    }

    public function resolvedPanelStatus(string $panel): ?string
    {
        $isRecorded = match ($panel) {
            'temperature' => $this->hasTemperature(),
            'vital_signs' => $this->hasBloodPressure(),
            'blood_test' => $this->hasBloodTest(),
            'urine_test' => $this->hasUrineTest(),
            'eyes_test' => $this->hasEyesTest(),
            'colour_blindness' => $this->hasColourBlindnessTest(),
            default => false,
        };

        if (! $isRecorded) {
            return null;
        }

        $column = match ($panel) {
            'temperature' => 'temperature_status',
            'vital_signs' => 'vital_signs_status',
            'blood_test' => 'blood_test_status',
            'urine_test' => 'urine_test_status',
            'eyes_test' => 'eyes_test_status',
            'colour_blindness' => 'colour_blindness_status',
            default => null,
        };

        $explicit = $column ? $this->{$column} : null;
        if (in_array($explicit, ['normal', 'abnormal'], true)) {
            return $explicit;
        }

        $auto = match ($panel) {
            'temperature' => $this->classifyTemperature(),
            'vital_signs' => $this->classifyVitalSigns(),
            'blood_test' => $this->classifyBloodTest(),
            'urine_test' => $this->classifyUrineTest(),
            'eyes_test' => $this->classifyEyesTest(),
            'colour_blindness' => $this->classifyColourBlindness(),
            default => ['tone' => 'warning'],
        };

        return $auto['tone'] === 'success' ? 'normal' : 'abnormal';
    }

    public function patientPanelBadge(string $panel): array
    {
        return match ($this->resolvedPanelStatus($panel)) {
            'normal' => ['label' => '✓ Complete · Normal', 'tone' => 'success', 'status' => 'normal'],
            'abnormal' => ['label' => '! Abnormal · Complete', 'tone' => 'danger', 'status' => 'abnormal'],
            default => ['label' => 'Pending', 'tone' => 'warning', 'status' => 'pending'],
        };
    }

    /**
     * Patient-facing screening summary: exposes temperature reading and Normal/Abnormal
     * completion status only, withholding blood test (FBC/Blood Sugar/Lipid), BP/SpO2/HR/Pulse/Pain Score,
     * urine kidney function, and eye test details.
     */
    public function patientSafeSummary(): array
    {
        return [
            'temperature_c' => $this->temperature_c !== null ? (float) $this->temperature_c : null,
            'temperature_done' => $this->hasTemperature(),
            'vital_signs_done' => $this->hasVitalSignsPanel(true),
            'blood_test_done' => $this->hasBloodTest(),
            'bp_done' => $this->hasBloodPressure(),
            'urine_done' => $this->hasUrineTest(),
            'eyes_done' => $this->hasEyesTest(),
            'colour_blindness_done' => $this->hasColourBlindnessTest(),
            'eye_test_done' => $this->hasEyeTestPanel(),
            'completed_count' => $this->completedCount(),
            'total_count' => 6,
            'panel_badges' => [
                'temperature' => $this->patientPanelBadge('temperature'),
                'vital_signs' => $this->patientPanelBadge('vital_signs'),
                'blood_test' => $this->patientPanelBadge('blood_test'),
                'urine_test' => $this->patientPanelBadge('urine_test'),
                'eyes_test' => $this->patientPanelBadge('eyes_test'),
                'colour_blindness' => $this->patientPanelBadge('colour_blindness'),
            ],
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
            'temperature_status' => $this->resolvedPanelStatus('temperature'),
            'temperature_recorded_at' => $this->temperature_recorded_at?->toIso8601String(),
            'vital_signs_done' => $this->hasVitalSignsPanel(true),
            'vital_signs_status' => $this->resolvedPanelStatus('vital_signs'),
            'blood_fbc_result' => $this->blood_fbc_result,
            'blood_sugar_result' => $this->blood_sugar_result,
            'blood_lipid_result' => $this->blood_lipid_result,
            'blood_test_notes' => $this->blood_test_notes,
            'blood_test_done' => $this->hasBloodTest(),
            'blood_test_status' => $this->resolvedPanelStatus('blood_test'),
            'blood_test_recorded_at' => $this->blood_test_recorded_at?->toIso8601String(),
            'bp_systolic' => $this->bp_systolic,
            'bp_diastolic' => $this->bp_diastolic,
            'spo2_percent' => $this->spo2_percent,
            'heart_rate_bpm' => $this->heart_rate_bpm,
            'pulse_bpm' => $this->pulse_bpm,
            'pain_score' => $this->pain_score,
            'bp_notes' => $this->bp_notes,
            'bp_done' => $this->hasBloodPressure(),
            'bp_recorded_at' => $this->bp_recorded_at?->toIso8601String(),
            'urine_result' => $this->urine_result,
            'urine_notes' => $this->urine_notes,
            'urine_done' => $this->hasUrineTest(),
            'urine_test_status' => $this->resolvedPanelStatus('urine_test'),
            'urine_recorded_at' => $this->urine_recorded_at?->toIso8601String(),
            'eyes_left' => $this->eyes_left,
            'eyes_right' => $this->eyes_right,
            'eyes_notes' => $this->eyes_notes,
            'eyes_done' => $this->hasEyesTest(),
            'eyes_test_status' => $this->resolvedPanelStatus('eyes_test'),
            'eyes_recorded_at' => $this->eyes_recorded_at?->toIso8601String(),
            'colour_blindness_result' => $this->colour_blindness_result,
            'colour_blindness_notes' => $this->colour_blindness_notes,
            'colour_blindness_done' => $this->hasColourBlindnessTest(),
            'colour_blindness_status' => $this->resolvedPanelStatus('colour_blindness'),
            'eye_test_done' => $this->hasEyeTestPanel(),
            'colour_blindness_recorded_at' => $this->colour_blindness_recorded_at?->toIso8601String(),
            'completed_count' => $this->completedCount(),
            'total_count' => 6,
            'status_badges' => $this->clinicalStatusBadges(),
        ];
    }

    /**
     * Detailed clinical classification & counts for Staff, Doctor, and Admin views.
     * Respects explicit Normal / Abnormal flags chosen by Staff, Doctor, or Admin.
     * Never exposed to Patient-facing summaries.
     */
    public function clinicalStatusBadges(): array
    {
        return [
            'temperature' => $this->applyExplicitBadgeOverride('temperature', $this->classifyTemperature()),
            'vital_signs' => $this->applyExplicitBadgeOverride('vital_signs', $this->classifyVitalSigns()),
            'blood_test' => $this->applyExplicitBadgeOverride('blood_test', $this->classifyBloodTest()),
            'urine_test' => $this->applyExplicitBadgeOverride('urine_test', $this->classifyUrineTest()),
            'eyes_test' => $this->applyExplicitBadgeOverride('eyes_test', $this->classifyEyesTest()),
            'colour_blindness' => $this->applyExplicitBadgeOverride('colour_blindness', $this->classifyColourBlindness()),
        ];
    }

    private function applyExplicitBadgeOverride(string $panel, array $auto): array
    {
        $status = $this->resolvedPanelStatus($panel);
        if ($status === null) {
            return $auto;
        }

        $column = match ($panel) {
            'temperature' => 'temperature_status',
            'vital_signs' => 'vital_signs_status',
            'blood_test' => 'blood_test_status',
            'urine_test' => 'urine_test_status',
            'eyes_test' => 'eyes_test_status',
            'colour_blindness' => 'colour_blindness_status',
            default => null,
        };
        $explicit = $column ? $this->{$column} : null;

        if ($explicit === 'normal') {
            return [
                'label' => str_starts_with($auto['label'], 'Normal') ? $auto['label'] : $auto['label'] . ' · Normal',
                'tone' => 'success',
                'status' => 'normal',
            ];
        }

        if ($explicit === 'abnormal') {
            return [
                'label' => str_contains(strtolower($auto['label']), 'abnormal') ? $auto['label'] : 'Abnormal · ' . $auto['label'],
                'tone' => 'danger',
                'status' => 'abnormal',
            ];
        }

        return $auto + ['status' => $status];
    }

    private function classifyTemperature(): array
    {
        if ($this->temperature_c === null) {
            return ['label' => 'Pending', 'tone' => 'warning'];
        }
        $temp = (float) $this->temperature_c;
        if ($temp < 36.0) {
            return ['label' => 'Low · ' . number_format($temp, 1) . ' °C (<36.0)', 'tone' => 'warning'];
        }
        if ($temp <= 37.5) {
            return ['label' => 'Normal · ' . number_format($temp, 1) . ' °C', 'tone' => 'success'];
        }
        if ($temp < 38.0) {
            return ['label' => 'Low-Grade Fever · ' . number_format($temp, 1) . ' °C', 'tone' => 'warning'];
        }

        return ['label' => 'Fever · ' . number_format($temp, 1) . ' °C (≥38.0)', 'tone' => 'danger'];
    }

    private function classifyVitalSigns(): array
    {
        if (! $this->hasBloodPressure()) {
            return ['label' => 'Pending BP/Vitals', 'tone' => 'warning'];
        }
        $sys = (int) $this->bp_systolic;
        $dia = (int) $this->bp_diastolic;
        $map = (int) round(($sys + (2 * $dia)) / 3);
        $tone = 'success';
        $bpLabel = 'Normal BP';
        if ($sys < 90 || $dia < 60) {
            $bpLabel = 'Low BP';
            $tone = 'warning';
        } elseif ($sys >= 140 || $dia >= 90) {
            $bpLabel = 'Stage 2 HTN';
            $tone = 'danger';
        } elseif ($sys >= 130 || $dia >= 80) {
            $bpLabel = 'Stage 1 HTN';
            $tone = 'warning';
        } elseif ($sys >= 120 && $dia < 80) {
            $bpLabel = 'Elevated BP';
            $tone = 'warning';
        }
        $parts = [$bpLabel, "MAP {$map}"];
        if ($this->spo2_percent !== null) {
            $spo2 = (int) $this->spo2_percent;
            $parts[] = "SpO2 {$spo2}%";
            if ($spo2 < 95) {
                $tone = 'danger';
            }
        }
        if ($this->heart_rate_bpm !== null) {
            $hr = (int) $this->heart_rate_bpm;
            if ($hr < 60 || $hr > 100) {
                $parts[] = "HR {$hr} bpm";
                if ($tone === 'success') {
                    $tone = 'warning';
                }
            }
        }

        return ['label' => implode(' · ', $parts), 'tone' => $tone];
    }

    private function classifyBloodTest(): array
    {
        $items = array_filter([
            $this->blood_fbc_result,
            $this->blood_sugar_result,
            $this->blood_lipid_result,
        ], fn ($v) => filled($v));
        $count = count($items);
        if ($count === 0) {
            return ['label' => '0/3 Pending', 'tone' => 'warning'];
        }
        $review = 0;
        foreach ($items as $value) {
            if (preg_match('/abnormal|high|elevated|borderline|low|diabetes|review|positive|critical/i', (string) $value)) {
                $review++;
            }
        }
        $normal = $count - $review;
        if ($review > 0) {
            return [
                'label' => "{$normal}/{$count} Normal · {$review} Review",
                'tone' => $review >= 2 ? 'danger' : 'warning',
            ];
        }

        return ['label' => "{$normal}/3 Normal", 'tone' => $count === 3 ? 'success' : 'warning'];
    }

    private function classifyUrineTest(): array
    {
        if (! filled($this->urine_result)) {
            return ['label' => 'Pending', 'tone' => 'warning'];
        }
        if (preg_match('/abnormal|protein|glucose|microalbumin|review|infection|blood|positive/i', (string) $this->urine_result)) {
            return ['label' => 'Kidney Review', 'tone' => 'warning'];
        }

        return ['label' => 'Kidney Normal', 'tone' => 'success'];
    }

    private function classifyEyesTest(): array
    {
        if (! $this->hasEyesTest()) {
            return ['label' => 'Pending', 'tone' => 'warning'];
        }
        $left = trim((string) $this->eyes_left);
        $right = trim((string) $this->eyes_right);
        $bothNormal = ($left === '6/6' && $right === '6/6');

        return [
            'label' => $bothNormal ? 'Normal (6/6)' : "Review ({$left}/{$right})",
            'tone' => $bothNormal ? 'success' : 'warning',
        ];
    }

    private function classifyColourBlindness(): array
    {
        if (! filled($this->colour_blindness_result)) {
            return ['label' => 'Pending', 'tone' => 'warning'];
        }
        if (preg_match('/deficien|abnormal|review|blind/i', (string) $this->colour_blindness_result)) {
            return ['label' => 'Deficiency Flagged', 'tone' => 'warning'];
        }

        return ['label' => 'Normal Vision', 'tone' => 'success'];
    }
}
