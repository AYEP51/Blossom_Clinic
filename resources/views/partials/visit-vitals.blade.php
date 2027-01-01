@if (isset($clinicalSummary) && is_array($clinicalSummary))
    @php
        $summaryItems = collect([
            'height' => ['label' => 'Height', 'icon' => 'ruler', 'lab' => false, 'attr' => 'data-vitals-height', 'data' => $clinicalSummary['height'] ?? null],
            'weight' => ['label' => 'Weight', 'icon' => 'scale', 'lab' => false, 'attr' => 'data-vitals-weight', 'data' => $clinicalSummary['weight'] ?? null],
            'bmi' => ['label' => 'BMI', 'icon' => 'activity', 'lab' => false, 'attr' => 'data-vitals-bmi', 'data' => $clinicalSummary['bmi'] ?? null],
            'temp' => ['label' => 'Temp', 'icon' => 'thermometer', 'lab' => false, 'attr' => null, 'data' => $clinicalSummary['temp'] ?? null],
            'blood' => ['label' => 'Blood Result', 'icon' => 'droplets', 'lab' => true, 'attr' => null, 'data' => $clinicalSummary['blood'] ?? null],
            'urine' => ['label' => 'Urine Result', 'icon' => 'flask-conical', 'lab' => true, 'attr' => null, 'data' => $clinicalSummary['urine'] ?? null],
        ])->filter(fn ($item) => ! empty($item['data']));
        $hasLiveVitals = (bool) $vitalsAppointment;
    @endphp
    <section
        class="panel panel-slim vitals-panel"
        data-summary-mode="merged"
        @if ($hasLiveVitals) data-live-vitals data-url="{{ route('clinic.vitals.latest', ['visit' => $vitalsAppointment->getRouteKey()]) }}" @endif
        aria-label="{{ $vitalsTitle ?? 'Health Snapshot' }}"
    >
        <div class="snapshot-header-row">
            <div class="snapshot-title-group">
                <span class="eyebrow">Latest Clinical Summary</span>
                <h2>{{ $vitalsTitle ?? 'Health Snapshot' }}</h2>
                <span class="muted snapshot-visit-meta" data-vitals-person>
                    @if ($summaryItems->isNotEmpty())
                        · Latest recorded across your visits
                    @else
                        · No data yet
                    @endif
                </span>
            </div>
            <span class="status-pill pill-compact {{ $summaryItems->isNotEmpty() ? 'success' : 'warning' }}" data-vitals-state>
                {{ $summaryItems->isNotEmpty() ? 'Recorded' : 'No data yet' }}
            </span>
        </div>
        @if ($summaryItems->isNotEmpty())
            <div class="health-snapshot-strip {{ $summaryItems->count() >= 5 ? 'has-six' : ($summaryItems->count() <= 3 ? 'is-compact' : 'has-four') }}">
                @foreach ($summaryItems as $key => $item)
                    @php
                        $entry = $item['data'];
                        $isLab = $item['lab'];
                        $tone = $entry['tone'] ?? null;
                        $display = $isLab ? ($entry['label'] ?? '') : ($entry['value'] ?? '');
                        $bmiCat = $key === 'bmi' ? ($entry['bmi_category'] ?? null) : null;
                        $chipClass = $bmiCat ? 'bmi-chip-' . str_replace('_', '-', $bmiCat['code']) : ($tone === 'danger' ? 'is-abnormal' : ($tone === 'success' ? 'is-normal' : ''));
                    @endphp
                    <div class="snapshot-chip {{ $chipClass }}" @if($key === 'bmi') data-vitals-bmi-chip @endif>
                        <span class="snapshot-icon {{ $isLab ? 'is-lab' : '' }} {{ $tone === 'danger' ? 'is-danger' : '' }}"><i data-lucide="{{ $item['icon'] }}" aria-hidden="true"></i></span>
                        <div>
                            <span>{{ $item['label'] }}</span>
                            @if ($key === 'bmi')
                                <div class="snapshot-bmi-row">
                                    <strong data-vitals-bmi>{{ $display }}</strong>
                                    <span class="bmi-pill {{ $bmiCat['class'] ?? '' }}" data-vitals-bmi-badge @if(!$bmiCat) hidden @endif>{{ $bmiCat['short'] ?? '' }}</span>
                                </div>
                            @else
                                <strong @if($item['attr']) {!! $item['attr'] !!} @endif class="{{ $tone === 'danger' ? 'text-danger' : ($tone === 'success' ? 'text-success' : '') }}">{{ $display }}</strong>
                            @endif
                            @if (! empty($entry['source']))
                                <small class="snapshot-source muted">{{ $entry['source'] }}</small>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="muted" style="margin:0;font-size:.82rem;">No clinical measurements recorded yet.</p>
        @endif
        <span class="sr-only" data-vitals-note>Height, weight, BMI &amp; temperature refresh from your latest visit; Blood &amp; Urine status remain from your latest Medical Checkup until a newer checkup is recorded.</span>
    </section>
@else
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
            @php($liveBmiCat = $vitalsAppointment?->bmiCategory())
            <div class="snapshot-chip {{ $liveBmiCat ? 'bmi-chip-' . str_replace('_', '-', $liveBmiCat['code']) : '' }}" data-vitals-bmi-chip>
                <span class="snapshot-icon"><i data-lucide="activity" aria-hidden="true"></i></span>
                <div>
                    <span>BMI</span>
                    <div class="snapshot-bmi-row">
                        <strong data-vitals-bmi>{{ $vitalsAppointment?->bmi ? number_format((float) $vitalsAppointment->bmi, 2) : 'Awaiting' }}</strong>
                        <span class="bmi-pill {{ $liveBmiCat['class'] ?? '' }}" data-vitals-bmi-badge @if(!$liveBmiCat) hidden @endif>{{ $liveBmiCat['short'] ?? '' }}</span>
                    </div>
                </div>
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
@endif
