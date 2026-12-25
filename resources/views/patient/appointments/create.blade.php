@extends('layouts.app')

@section('title', 'Book Appointment - Blossom Clinic')
@section('eyebrow', 'Patient Portal')
@section('page_title', 'Book Appointment')

@section('content')
    {{-- Booking page: patient selects visit type and one of 7 independent 2-hour slot windows (max 10 patients/window). --}}
    @if ($afterHoursCheckupOnly ?? false)
        <section class="slim-alert-ribbon is-amber" role="status" style="margin-bottom:10px;">
            <span class="slim-alert-icon"><i data-lucide="clock-alert" aria-hidden="true"></i></span>
            <div class="slim-alert-copy">
                <strong>Outpatient Bookings Closed (After 10:00 PM)</strong> ·
                <span class="muted">Outpatient is open Mon–Sat, 8:00 AM – 10:00 PM. Advance Medical Checkup booking is open — auto-selected for <strong>{{ \Carbon\Carbon::parse($selectedDate)->format('D, d M Y') }}</strong> (1 day ahead, standard 2-hour slots).</span>
            </div>
        </section>
    @endif
    <form id="patient-booking-form" class="grid booking-compact" method="POST" action="{{ route('patient.appointments.store') }}">
        @csrf

        <section class="panel panel-slim booking-vertical-panel">
            <div class="panel-title">
                <div>
                    <h2>Book Appointment &amp; Symptom Pre-Check</h2>
                    <span class="muted">Monday to Saturday · 8:00 AM – 10:00 PM · Independent 2-hour windows</span>
                </div>
                <span class="status-pill pill-compact">{{ count($availableWindows ?? []) }} / {{ count($slotWindows ?? []) }} time windows open</span>
            </div>
            <div class="stepper booking-stepper-slim" style="--steps:3">
                <div class="step active">1. Visit Type &amp; Date</div>
                <div class="step active">2. 2-Hour Slot (10 Max)</div>
                <div class="step">3. Symptoms &amp; QR</div>
            </div>

            <div class="kv-table-wrap booking-section-block">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row">
                            <th colspan="4">1. Visit Details &amp; Doctor Assignment</th>
                        </tr>
                        <tr>
                            <th><label for="service_type">Visit Type</label></th>
                            <td>
                                <select id="service_type" name="service_type" required>
                                    @if ($outpatientBookingOpen ?? true)
                                        <option value="outpatient" @selected(($selectedServiceType ?? 'outpatient') === 'outpatient')>Outpatient Consultation</option>
                                    @endif
                                    <option value="medical_checkup" @selected(($selectedServiceType ?? 'outpatient') === 'medical_checkup' || ($afterHoursCheckupOnly ?? false))>Medical Checkup (Full Screening)</option>
                                </select>
                            </td>
                            <th><label for="appointment_date">Visit Date</label></th>
                            <td>
                                <input id="appointment_date" name="appointment_date" type="date" value="{{ old('appointment_date', $selectedDate ?? $today) }}" min="{{ $minDate ?? $today }}" max="{{ $maxDate ?? $today }}" required>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="slot_window">Available 2-Hour Slot</label></th>
                            <td>
                                <select id="slot_window" class="booking-slot-select" name="slot_window" required aria-describedby="slotWindowHelp">
                                    <option value="">Choose an open 2-hour slot</option>
                                    @foreach (($availableWindows ?? []) as $window)
                                        <option value="{{ $window['key'] }}" @selected(old('slot_window') === $window['key'])>
                                            {{ $window['label'] }} ({{ $window['remaining'] }}/{{ $window['capacity'] }} slots left)
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <th>Doctor Assignment</th>
                            <td>
                                <strong>Assigned by Queue</strong> · <span class="muted">Room 1–4, FCFS</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="booking-flow-preview" id="serviceFlowPreview"></p>

            <div class="booking-section-block">
                <div class="booking-section-head">
                    <h3>2. Choose a 2-Hour Time Window</h3>
                    <span class="status-pill pill-compact">Max 10 Patients / Slot</span>
                </div>
                <span class="muted" id="slotWindowHelp" style="display:block;font-size:.7rem;margin-bottom:6px;">Each window is tracked independently — booking one slot does not affect other windows.</span>
                @if ($selectedDateIsSunday ?? false)
                    <div class="status-pill warning">Clinic is closed on Sundays. Please pick a Monday–Saturday date above.</div>
                @elseif (!empty($slotWindows))
                    <p class="booking-slot-readout" id="slotTileReadout">Tap any open time window card below to select it:</p>
                    <div class="slot-window-grid booking-slot-grid-slim" role="group" aria-label="2-hour time slot windows">
                        @foreach ($slotWindows as $window)
                            @php
                                $pct = (int) min(100, round(($window['booked'] / max(1, $window['capacity'])) * 100));
                                $isOldSelected = old('slot_window') === $window['key'];
                            @endphp
                            <button
                                type="button"
                                class="slot-tile {{ $window['is_available'] ? 'is-open' : 'is-closed' }} {{ $isOldSelected ? 'is-selected' : '' }}"
                                data-slot-tile="{{ $window['key'] }}"
                                data-slot-label="{{ $window['label'] }}"
                                data-slot-remaining="{{ $window['remaining'] }}"
                                @disabled(! $window['is_available'])
                            >
                                <div class="slot-tile-head">
                                    <strong>{{ $window['label'] }}</strong>
                                    <span class="slot-tile-pill">
                                        @if ($window['is_full'])
                                            Closed (10/10 Full)
                                        @elseif ($window['is_past'])
                                            Closed (Ended)
                                        @elseif (! $window['is_available'])
                                            Closed
                                        @else
                                            {{ $window['remaining'] }}/10 left
                                        @endif
                                    </span>
                                </div>
                                <span class="slot-tile-meta">
                                    {{ $window['booked'] }}/{{ $window['capacity'] }} booked
                                </span>
                                <span class="slot-meter" aria-hidden="true"><span class="slot-meter-fill" style="width:{{ $pct }}%"></span></span>
                            </button>
                        @endforeach
                    </div>
                @endif

                {{-- Hidden compatibility control for legacy arrival-time tests without cluttering patient booking UI. --}}
                @if ($outpatientBookingOpen ?? true)
                    <div hidden aria-hidden="true">
                        <select id="appointment_time" class="booking-slot-select" name="appointment_time">
                            <option value="">Use selected 2-hour window</option>
                            @foreach ($timeSlots as $slot)
                                <option value="{{ $slot }}" @selected(old('appointment_time') === $slot)>{{ $slot }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>

            <div class="booking-section-block">
                <div class="booking-section-head">
                    <h3>3. Symptom / Visit Selection</h3>
                    <span class="muted" style="font-size:.7rem;">Select at least 1 symptom or checkup reason</span>
                </div>
                <div class="symptom-grid booking-symptom-grid-slim">
                    @foreach ($symptoms as $symptom)
                        <label class="symptom-option">
                            <input type="checkbox" name="symptom_details[]" value="{{ $symptom }}" @checked(in_array($symptom, old('symptom_details', ['Fever'])))>
                            <span>{{ $symptom }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="kv-table-wrap" style="margin-top:8px;">
                    <table class="kv-table">
                        <tbody>
                            <tr>
                                <th><label for="reason">Reason / Notes</label></th>
                                <td colspan="3">
                                    <textarea id="reason" name="reason" rows="2" placeholder="Consultation or checkup purpose (optional)">{{ old('reason') }}</textarea>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="check" aria-hidden="true"></i> Confirm Booking</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('patient.appointments.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </section>
    </form>

    <section class="panel" id="booking-closed-notice" hidden role="status"><h2>Bookings are closed</h2><p>Please return on the next clinic day from 8:00 AM (Malaysia time).</p></section>
    <script>
        const serviceTypeSelect = document.getElementById('service_type');
        const serviceFlowPreview = document.getElementById('serviceFlowPreview');
        const dateInput = document.getElementById('appointment_date');
        const flowDescriptions = {
            outpatient: 'Outpatient Flow: Booking -> QR Check-In -> Measurement -> Vital Signs -> Consultation -> Medication -> Payment -> Complete',
            medical_checkup: 'Medical Checkup Flow: Booking -> QR Check-In -> Measurement -> Vital Signs -> Blood Test -> Urine Test -> Eye Test -> Consultation -> Medication -> Payment -> Complete',
        };
        const updateFlowPreview = () => {
            if (serviceTypeSelect && serviceFlowPreview) {
                serviceFlowPreview.textContent = flowDescriptions[serviceTypeSelect.value] || flowDescriptions.outpatient;
            }
        };
        if (serviceTypeSelect) {
            serviceTypeSelect.addEventListener('change', updateFlowPreview);
            updateFlowPreview();
        }
        if (dateInput) {
            dateInput.addEventListener('change', () => {
                if (!dateInput.value) return;
                const nextUrl = new URL(window.location.href);
                nextUrl.searchParams.set('date', dateInput.value);
                if (serviceTypeSelect?.value) nextUrl.searchParams.set('service_type', serviceTypeSelect.value);
                window.location.href = nextUrl.toString();
            });
        }

        const windowSelect = document.getElementById('slot_window');
        const slotTiles = Array.from(document.querySelectorAll('[data-slot-tile]'));
        const tileReadout = document.getElementById('slotTileReadout');
        const syncTilesFromSelect = () => {
            if (!windowSelect || !slotTiles.length) return;
            const activeVal = windowSelect.value;
            slotTiles.forEach((btn) => {
                const match = btn.dataset.slotTile === activeVal && activeVal !== '';
                btn.classList.toggle('is-selected', match);
                if (match && tileReadout) {
                    tileReadout.textContent = `Selected slot: ${btn.dataset.slotLabel} (${btn.dataset.slotRemaining}/10 slots available)`;
                }
            });
            if (!activeVal && tileReadout) {
                tileReadout.textContent = 'Tap any open time window card below to select it:';
            }
        };
        slotTiles.forEach((btn) => {
            btn.addEventListener('click', () => {
                if (!windowSelect || btn.disabled) return;
                windowSelect.value = btn.dataset.slotTile;
                syncTilesFromSelect();
            });
        });
        windowSelect?.addEventListener('change', syncTilesFromSelect);
        syncTilesFromSelect();

        const bookedSlots = @json($bookedSlots);
        const today = @json($today);
        const slotSelect = document.getElementById('appointment_time');
        if (slotSelect) {
            const serverNow = new Date(@json(now()->toIso8601String())).getTime();
            const loadedAt = performance.now();
            const loadedWallTime = Date.now();
            const refreshSlots = () => {
                const currentTime = serverNow + Math.max(performance.now() - loadedAt, Date.now() - loadedWallTime);
                const closingTime = new Date(`${today}T22:00:00+08:00`).getTime();
                const isTodayOutpatient = (!dateInput || dateInput.value === today) && (!serviceTypeSelect || serviceTypeSelect.value === 'outpatient');
                if (currentTime >= closingTime && isTodayOutpatient) {
                    if (slotSelect.form) slotSelect.form.hidden = true;
                    document.getElementById('booking-closed-notice').hidden = false;
                    slotSelect.disabled = true;
                    if (windowSelect) windowSelect.disabled = true;
                    return;
                }
                const earliest = currentTime + 10 * 60 * 1000;
                const taken = bookedSlots[today] || [];
                [...slotSelect.options].filter((option) => option.value).forEach((option) => {
                    const slotTime = new Date(`${today}T${option.value}:00+08:00`).getTime();
                    if (taken.includes(option.value) || slotTime <= earliest) option.remove();
                });
            };
            refreshSlots();
            window.setInterval(refreshSlots, 1000);
            window.addEventListener('pageshow', refreshSlots);
            document.addEventListener('visibilitychange', refreshSlots);
            slotSelect.form?.addEventListener('submit', (event) => {
                refreshSlots();
                if (windowSelect && !windowSelect.value && !slotSelect.value) {
                    event.preventDefault();
                    windowSelect.reportValidity();
                }
            });
        }
    </script>
@endsection
