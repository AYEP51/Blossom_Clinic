@extends('layouts.app')

@section('title', 'Appointment List - Blossom Clinic')
@section('eyebrow', 'Doctor / Appointment List')
@section('page_title', 'Appointment List')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Assigned Appointments</h2>
            <a class="btn btn-secondary" href="{{ route('doctor.queue.index') }}">View Patient Queue</a>
        </div>
        <form class="search-form" method="GET" action="{{ route('doctor.appointments.index') }}">
            <input name="search" value="{{ $search }}" placeholder="Search patient name, IC, phone, symptoms, or status">
            <button class="btn btn-secondary" type="submit">Search</button>
            @if ($search)
                <a class="text-link" href="{{ route('doctor.appointments.index') }}">Clear</a>
            @endif
        </form>
        <div class="grid">
            @forelse ($appointments as $appointment)
                <article class="panel">
                    <div class="panel-title">
                        <div>
                            <h3>{{ $appointment->patient->patient_name }}</h3>
                            <p class="muted">{{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }} · {{ $appointment->queue?->queue_number ?? 'No queue yet' }}</p>
                        </div>
                        <span class="status-pill">{{ str_replace('_', ' ', $appointment->appointment_status) }}</span>
                    </div>

                    <div class="detail-grid">
                        <div class="detail-item">
                            <span>Symptoms</span>
                            <strong>{{ implode(', ', $appointment->symptom_details ?? []) }}</strong>
                        </div>
                        <div class="detail-item">
                            <span>Payment</span>
                            <strong>{{ $appointment->payment?->payment_status ?? 'pending' }}</strong>
                        </div>
                        <div class="detail-item">
                            <span>Reason</span>
                            <strong>{{ $appointment->reason ?? '-' }}</strong>
                        </div>
                    </div>

                    @if (in_array($appointment->appointment_status, ['in_consultation', 'waiting']) || $appointment->queue?->queue_status === 'called')
                        <form class="completion-form" method="POST" action="{{ route('doctor.appointments.complete', $appointment) }}">
                            @csrf
                            <div class="form-grid">
                                <div class="field">
                                    <label>Diagnosis</label>
                                    <input name="diagnosis" value="{{ old('diagnosis', 'Acute post-viral fatigue') }}" required>
                                </div>
                                <div class="field">
                                    <label>Medicine</label>
                                    <input name="medicine" value="{{ old('medicine', 'Medication A 500mg, Medication B 100mg') }}">
                                </div>
                                <div class="field full">
                                    <label>Treatment</label>
                                    <textarea name="treatment" required>{{ old('treatment', 'Recommended rest, hydration, and follow-up if symptoms persist.') }}</textarea>
                                </div>
                                <div class="field">
                                    <label>Follow-Up Date</label>
                                    <input name="follow_up_at" type="datetime-local" value="{{ old('follow_up_at', now()->addWeeks(2)->format('Y-m-d\TH:i')) }}">
                                </div>
                                <div class="field">
                                    <label>Prescription Record</label>
                                    <input name="prescription_record" value="{{ old('prescription_record', 'Medication A once daily and Medication B once daily.') }}">
                                </div>
                                <div class="field full">
                                    <label>Doctor Notes</label>
                                    <textarea name="notes">{{ old('notes', 'Patient reviewed for selected symptoms and treatment plan explained.') }}</textarea>
                                </div>
                            </div>
                            <button class="btn btn-primary" type="submit">Update Patient Medical Records</button>
                        </form>
                    @elseif ($appointment->medicalRecord)
                        <p class="status-pill success">Medical record updated</p>
                    @else
                        <p class="muted">Record form appears when the patient is waiting, called, or in consultation.</p>
                    @endif
                </article>
            @empty
                <p>No appointments assigned.</p>
            @endforelse
        </div>
    </section>
@endsection
