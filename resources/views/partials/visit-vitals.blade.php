<section class="panel vitals-panel" data-live-vitals data-url="{{ route('clinic.vitals.latest') }}" aria-label="{{ $vitalsTitle }}">
    <div class="panel-title"><div><span class="eyebrow">Clinic IoT station</span><h2>{{ $vitalsTitle }}</h2></div><span class="status-pill {{ $vitalsAppointment?->vitals_recorded_at ? 'success' : 'warning' }}" data-vitals-state>{{ $vitalsAppointment?->vitals_recorded_at ? 'Recorded' : ($vitalsAppointment?->prototype_recorded_at ? 'Prototype demo' : 'Awaiting measurement') }}</span></div>
    <p class="muted" data-vitals-person>@if($vitalsAppointment) Visit #{{ $vitalsAppointment->id }} @if(auth()->user()->role !== 'patient') · {{ $vitalsAppointment->patient->patient_name }} @endif @else No visit measurement yet @endif</p>
    <div class="detail-grid">
        <div class="detail-item"><span>Height</span><strong data-vitals-height>{{ $vitalsAppointment?->height_cm ? $vitalsAppointment->height_cm . ' cm' : ($vitalsAppointment?->prototype_demo_height_cm ? $vitalsAppointment->prototype_demo_height_cm . ' cm (demo)' : 'Awaiting') }}</strong></div>
        <div class="detail-item"><span>Weight</span><strong data-vitals-weight>{{ $vitalsAppointment?->weight_kg ? $vitalsAppointment->weight_kg . ' kg' : 'Awaiting' }}</strong></div>
        <div class="detail-item"><span>BMI</span><strong data-vitals-bmi>{{ $vitalsAppointment?->bmi ?? 'Awaiting' }}</strong></div>
    </div>
    <p class="muted" data-vitals-note>{{ $vitalsAppointment?->prototype_recorded_at && ! $vitalsAppointment?->vitals_recorded_at ? 'Prototype object × 10, saved as a labelled demonstration. This is not the patient’s real height or BMI.' : 'Updates automatically after the station saves stable readings. A clinician should interpret BMI with the patient’s history.' }}</p>
</section>
