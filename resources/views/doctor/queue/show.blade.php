@extends('layouts.app')

@section('title', 'Queue Detail - Blossom Clinic')
@section('eyebrow', 'Doctor / Patient Queue')
@section('page_title', 'Patient Queue Detail')

@section('content')
    {{-- Doctor consultation form: records diagnosis, treatment, medicine, and notes. --}}
    <div class="grid">
        <section class="panel">
            <div class="panel-title">
                <h2>{{ $appointment->patient->patient_name }}</h2>
                <a class="btn btn-secondary btn-small" href="{{ route('doctor.queue.index') }}"><i data-lucide="arrow-left"></i> Back</a>
            </div>
            <div class="detail-grid"><div class="detail-item"><span>Height</span><strong>{{ $appointment->height_cm ?? "Not recorded" }} {{ $appointment->height_cm ? "cm" : "" }}</strong></div><div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ?? "Not recorded" }} {{ $appointment->weight_kg ? "kg" : "" }}</strong></div><div class="detail-item"><span>BMI</span><strong>{{ $appointment->bmi ?? 'Not recorded' }}</strong></div>
                @if($appointment->prototype_demo_height_cm)<div class="detail-item"><span>Prototype demo · not clinical</span><strong>{{ $appointment->prototype_demo_height_cm }} cm (object × 10)</strong></div>@endif
                <div class="detail-item"><span>Queue</span><strong>{{ $queue->queue_number ?? 'Pending' }}</strong></div>
                <div class="detail-item"><span>Patient ID</span><strong>#{{ $appointment->patient->id }}</strong></div>
                <div class="detail-item"><span>Status</span><strong>{{ str_replace('_', ' ', $queue->queue_status) }}</strong></div>
                <div class="detail-item"><span>Payment</span><strong>{{ $appointment->payment?->payment_status ?? 'pending' }}</strong></div>
                <div class="detail-item"><span>Appointment</span><strong>{{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</strong></div>
                <div class="detail-item"><span>Symptoms</span><strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong></div>
                <div class="detail-item"><span>Reason</span><strong>{{ $appointment->reason ?? '-' }}</strong></div>
            </div>
        </section>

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
                            <label>Follow-Up Date</label>
                            <input name="follow_up_at" type="datetime-local" value="{{ old('follow_up_at', $record?->follow_up_at?->format('Y-m-d\TH:i') ?? now()->addWeeks(2)->format('Y-m-d\TH:i')) }}">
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
