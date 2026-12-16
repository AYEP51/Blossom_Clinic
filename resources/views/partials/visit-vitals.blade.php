<section class="panel vitals-panel" data-live-vitals data-url="{{ route('clinic.vitals.latest', $vitalsAppointment ? ['appointment_id' => $vitalsAppointment->id] : []) }}" aria-label="{{ $vitalsTitle }}">
    <div class="panel-title"><div><span class="eyebrow">Clinic IoT station</span><h2>{{ $vitalsTitle }}</h2></div><span class="status-pill {{ $vitalsAppointment?->hasPrototypeHeight() ? 'warning' : ($vitalsAppointment?->vitals_recorded_at ? 'success' : 'warning') }}" data-vitals-state>{{ $vitalsAppointment?->vitals_recorded_at ? 'Measurements saved' : 'Awaiting measurement' }}</span></div>
    <p class="muted" data-vitals-person>@if($vitalsAppointment) Visit #{{ $vitalsAppointment->id }} · {{ $vitalsAppointment->serviceTypeLabel() }} @if(auth()->user()->role !== 'patient') · {{ $vitalsAppointment->patient->patient_name }} @endif @else No visit measurement yet @endif</p>
    <div class="detail-grid">
        <div class="detail-item"><span>Height</span><strong data-vitals-height>{{ $vitalsAppointment?->height_cm ? $vitalsAppointment->displayHeight() : ($vitalsAppointment?->prototype_demo_height_cm ? $vitalsAppointment->prototype_demo_height_cm . ' cm' : 'Awaiting') }}</strong></div>
        <div class="detail-item"><span>Weight</span><strong data-vitals-weight>{{ $vitalsAppointment?->weight_kg ? $vitalsAppointment->weight_kg . ' kg' : 'Awaiting' }}</strong></div>
        <div class="detail-item"><span>BMI</span><strong data-vitals-bmi>{{ $vitalsAppointment?->bmi ?? 'Awaiting' }}</strong></div>
        <div class="detail-item"><span>Temperature</span><strong data-vitals-temperature>{{ $vitalsAppointment?->screening?->temperature_c ? $vitalsAppointment->screening->temperature_c . ' °C' : 'Awaiting' }}</strong></div>
    </div>
    <p class="muted" data-vitals-note>{{ $vitalsAppointment?->hasPrototypeHeight() ? 'Prototype reading · weight and BMI pending.' : 'Updates automatically after the clinic station saves stable readings.' }}</p>
</section>
