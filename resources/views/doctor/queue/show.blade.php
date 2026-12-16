@extends('layouts.app')

@section('title', 'Queue Detail - Blossom Clinic')
@section('eyebrow', 'Doctor / Patient Queue')
@section('page_title', 'Patient Queue Detail')

@section('content')
    {{-- Doctor consultation form: records diagnosis, treatment, medicine, and notes. --}}
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <h2 style="margin:0;">{{ $appointment->patient->patient_name }}</h2>
                    <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $appointment->serviceTypeLabel() }}</span>
                </div>
                <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="arrow-left"></i> Back</a>
            </div>
            @php($scr = $appointment->screening)
            <div class="detail-grid">
                <div class="detail-item"><span>Height</span><strong>{{ $appointment->displayHeight() }}</strong></div>
                <div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ?? 'Not recorded' }} {{ $appointment->weight_kg ? 'kg' : '' }}</strong></div>
                <div class="detail-item"><span>BMI</span><strong>{{ $appointment->displayBmi() }}</strong></div>
                <div class="detail-item"><span>Temperature</span><strong>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</strong></div>
                <div class="detail-item"><span>Queue</span><strong>{{ $queue->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ str_replace('_', ' ', $queue->queue_status) }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }}@if($appointment->payment) (RM {{ number_format((float) $appointment->payment->payment_amount, 2) }})@endif</strong></div>
                <div class="detail-item"><span>Appointment</span><strong>{{ $appointment->appointment_date->format('M d, Y') }} · {{ $appointment->slotWindowLabel() }}</strong></div>
                <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
            </div>
        </section>

        @if ($appointment->isMedicalCheckup())
            <section class="panel">
                <div class="panel-title">
                    <h2>Medical Checkup Clinical Screening Results</h2>
                    <span class="status-pill">{{ $scr ? $scr->clinicalSummary()['completed_count'] : 0 }} / 5 tests saved</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table">
                        <thead>
                            <tr>
                                <th>Test Item</th>
                                <th>Clinical Result</th>
                                <th>Notes / Pulse</th>
                                <th>Recorded</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Temperature</strong></td>
                                <td>{{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Pending' }}</td>
                                <td>—</td>
                                <td>{{ $scr?->temperature_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Blood Pressure</strong></td>
                                <td>{{ $scr?->hasBloodPressure() ? $scr->bp_systolic.'/'.$scr->bp_diastolic.' mmHg' : 'Pending' }}</td>
                                <td>{{ $scr?->pulse_bpm ? 'Pulse '.$scr->pulse_bpm.' bpm' : ($scr?->bp_notes ?? '—') }}</td>
                                <td>{{ $scr?->bp_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Urine Test</strong></td>
                                <td>{{ $scr?->urine_result ?? 'Pending' }}</td>
                                <td>{{ $scr?->urine_notes ?? '—' }}</td>
                                <td>{{ $scr?->urine_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Eyes Test</strong></td>
                                <td>{{ $scr?->hasEyesTest() ? 'Left: '.$scr->eyes_left.' · Right: '.$scr->eyes_right : 'Pending' }}</td>
                                <td>{{ $scr?->eyes_notes ?? '—' }}</td>
                                <td>{{ $scr?->eyes_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Colour Blindness</strong></td>
                                <td>{{ $scr?->colour_blindness_result ?? 'Pending' }}</td>
                                <td>{{ $scr?->colour_blindness_notes ?? '—' }}</td>
                                <td>{{ $scr?->colour_blindness_recorded_at?->format('h:i A') ?? '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        @endif

        <section class="panel">
            <div class="panel-title">
                <h2>Medicine & Consultation Record</h2>
                @if ($record)
                    <span class="status-pill success">Existing record</span>
                @endif
            </div>

            @if (in_array($queue->queue_status, ['called', 'in_consultation']))
                <form class="completion-form" method="POST" action="{{ route('doctor.appointments.complete', $appointment) }}">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label>Diagnosis</label>
                            <input name="diagnosis" value="{{ old('diagnosis', $record->diagnosis ?? 'Acute post-viral fatigue') }}" required>
                        </div>
                        <div class="field">
                            <label>Medicine</label>
                            <input name="medicine" value="{{ old('medicine', $record->medicine ?? 'Medication A 500mg, Medication B 100mg') }}">
                        </div>
                        <div class="field full">
                            <label>Treatment</label>
                            <textarea name="treatment" required>{{ old('treatment', $record->treatment ?? 'Recommended rest, hydration, and follow-up if symptoms persist.') }}</textarea>
                        </div>
                        <div class="field">
                            <label for="consultation_fee">Consultation &amp; Treatment Fee (RM)</label>
                            <input id="consultation_fee" name="consultation_fee" type="number" step="0.01" min="0" max="10000" value="{{ old('consultation_fee', $record?->consultation_fee ?? $appointment->payment?->payment_amount ?? ($appointment->isMedicalCheckup() ? '150.00' : '80.00')) }}" required>
                            <p class="muted">Patient invoice amount will be billed at this RM amount.</p>
                        </div>
                        <div class="field">
                            <label for="follow_up_date">Follow-Up Appointment Date (Optional)</label>
                            <input id="follow_up_date" name="follow_up_date" type="date" value="{{ old('follow_up_date', $record?->follow_up_date?->format('Y-m-d') ?? $record?->follow_up_at?->format('Y-m-d') ?? '') }}">
                            <p class="muted">Leave blank if no follow-up is required. Choosing a date triggers an alert on the patient's dashboard.</p>
                        </div>
                        <div class="field">
                            <label>Prescription Record</label>
                            <input name="prescription_record" value="{{ old('prescription_record', $record->prescription_record ?? 'Medication A once daily and Medication B once daily.') }}">
                        </div>
                        <div class="field full">
                            <label>Doctor Notes</label>
                            <textarea name="notes">{{ old('notes', $record->notes ?? 'Patient reviewed for selected symptoms and treatment plan explained.') }}</textarea>
                        </div>
                    </div>
                    <button class="btn btn-primary" type="submit"><i data-lucide="file-check-2"></i> Save Record & Complete Patient</button>
                </form>
            @else
                <p class="muted">
                    @if ($queue->queue_status === 'waiting')
                        Call this patient first to assign the consultation to {{ $doctor->room }} and open the medicine form.
                    @else
                        This consultation is completed. The record is available in History Report.
                    @endif
                </p>
            @endif
        </section>
    </div>
@endsection
