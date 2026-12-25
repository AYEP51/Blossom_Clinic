<section class="panel panel-slim vitals-panel" data-live-vitals data-url="{{ route('clinic.vitals.latest', $vitalsAppointment ? ['visit' => $vitalsAppointment->getRouteKey()] : []) }}" aria-label="{{ $vitalsTitle ?? 'Health Snapshot' }}">
    @php($snapshotScreening = $vitalsAppointment?->screening)
    <div class="snapshot-header-row">
        <div class="snapshot-title-group">
            <span class="eyebrow">{{ ($showLabStatus ?? false) ? 'Latest Clinical Summary' : 'Clinic IoT Sensor' }}</span>
            <h2>{{ $vitalsTitle ?? 'Health Snapshot' }}</h2>
            <span class="muted snapshot-visit-meta" data-vitals-person>@if($vitalsAppointment) · Visit #{{ $vitalsAppointment->id }} · {{ $vitalsAppointment->serviceTypeLabel() }} @if(auth()->user()->role !== 'patient') · {{ $vitalsAppointment->patient->patient_name }} @endif @else · No measurement yet @endif</span>
        </div>
        <span class="status-pill pill-compact {{ $vitalsAppointment?->vitals_recorded_at ? 'success' : 'warning' }}" data-vitals-state>
            {{ $vitalsAppointment?->vitals_recorded_at ? 'Recorded' : 'Awaiting' }}
        </span>
    </div>
    <div class="health-snapshot-strip {{ ($showLabStatus ?? false) ? 'has-six' : 'has-four' }}">
        <div class="snapshot-chip">
            <span class="snapshot-icon"><i data-lucide="ruler" aria-hidden="true"></i></span>
            <div><span>Height</span><strong data-vitals-height>{{ $vitalsAppointment?->height_cm ? $vitalsAppointment->displayHeight() : ($vitalsAppointment?->prototype_demo_height_cm ? $vitalsAppointment->prototype_demo_height_cm . ' cm' : 'Awaiting') }}</strong></div>
        </div>
        <div class="snapshot-chip">
            <span class="snapshot-icon"><i data-lucide="scale" aria-hidden="true"></i></span>
            <div><span>Weight</span><strong data-vitals-weight>{{ $vitalsAppointment?->weight_kg ? number_format((float) $vitalsAppointment->weight_kg, 1) . ' kg' : 'Awaiting' }}</strong></div>
        </div>
        <div class="snapshot-chip">
            <span class="snapshot-icon"><i data-lucide="activity" aria-hidden="true"></i></span>
            <div><span>BMI</span><strong data-vitals-bmi>{{ $vitalsAppointment?->bmi ?? 'Awaiting' }}</strong></div>
        </div>
        <div class="snapshot-chip">
            <span class="snapshot-icon"><i data-lucide="thermometer" aria-hidden="true"></i></span>
            <div><span>Temp</span><strong>{{ $snapshotScreening?->temperature_c !== null ? number_format((float) $snapshotScreening->temperature_c, 1) . ' °C' : 'Awaiting' }}</strong></div>
        </div>
        @if ($showLabStatus ?? false)
            <div class="snapshot-chip">
                <span class="snapshot-icon is-lab"><i data-lucide="droplets" aria-hidden="true"></i></span>
                <div><span>Blood Result</span><strong>{{ $snapshotScreening && $snapshotScreening->hasBloodTest() ? '✓ Completed' : 'Awaiting' }}</strong></div>
            </div>
            <div class="snapshot-chip">
                <span class="snapshot-icon is-lab"><i data-lucide="flask-conical" aria-hidden="true"></i></span>
                <div><span>Urine Result</span><strong>{{ $snapshotScreening && $snapshotScreening->hasUrineTest() ? '✓ Completed' : 'Awaiting' }}</strong></div>
            </div>
        @endif
    </div>
    <span class="sr-only" data-vitals-note>{{ ($showLabStatus ?? false) ? 'Height, weight & BMI sync automatically. Lab values remain confidential with your doctor.' : 'Height, weight & BMI sync automatically.' }}</span>
</section>
