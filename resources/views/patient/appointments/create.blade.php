@extends('layouts.app')

@section('title', 'Book Appointment - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Book Appointment')

@section('content')
    {{-- Booking page: patient selects visit type (Outpatient / Medical Checkup) and open 2-hour slot window (max 10 patients/window). --}}
    @if (! $bookingOpen || (empty($timeSlots) && empty($availableWindows)))
        <section class="panel" role="status"><h2>{{ $bookingOpen ? 'No booking slots left today' : 'Bookings are closed' }}</h2><p class="muted">Please book on {{ $nextOpening->format('l, d M Y') }} from 8:00 AM. Bookings open Monday to Saturday, 8:00 AM–10:00 PM (Malaysia time). Each 2-hour slot accepts up to 10 patients.</p><a class="btn btn-secondary" href="{{ route('patient.appointments.index') }}"><i data-lucide="eye" aria-hidden="true"></i> View my appointments</a></section>
    @else
    <form id="patient-booking-form" class="grid" method="POST" action="{{ route('patient.appointments.store') }}">
        @csrf

        <section class="panel">
            <div class="panel-title">
                <h2>Book Appointment &amp; Symptom Pre-Check</h2>
                <span class="status-pill">{{ count($availableWindows ?? []) }} / {{ count($slotWindows ?? []) }} time windows open</span>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step active">1. Visit Type &amp; Symptoms</div>
                <div class="step active">2. 2-Hour Slot Window</div>
                <div class="step">3. Receive your booking QR</div>
            </div>

            <div class="two-column booking-columns">
                <div class="grid">
                    <div class="field">
                        <label for="service_type">Visit Type</label>
                        <select id="service_type" name="service_type" required>
                            <option value="outpatient" @selected(($selectedServiceType ?? 'outpatient') === 'outpatient')>Outpatient Consultation</option>
                            <option value="medical_checkup" @selected(($selectedServiceType ?? 'outpatient') === 'medical_checkup')>Medical Checkup (Full Screening)</option>
                        </select>
                        <p class="muted" id="serviceFlowPreview"></p>
                    </div>

                    <div>
                        <h3>Symptom / Visit Selection</h3>
                        <div class="symptom-grid">
                            @foreach ($symptoms as $symptom)
                                <label class="symptom-option">
                                    <input type="checkbox" name="symptom_details[]" value="{{ $symptom }}" @checked(in_array($symptom, old('symptom_details', ['Fever'])))>
                                    <span>{{ $symptom }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="field">
                        <label for="reason">Reason / Notes</label>
                        <textarea id="reason" name="reason" placeholder="Consultation or checkup purpose">{{ old('reason') }}</textarea>
                    </div>
                </div>

                <aside class="grid">
                    <div class="panel">
                        <div class="panel-title">
                            <h3>Doctor Assignment</h3>
                        </div>
                        <h2>Assigned by Queue</h2>
                        <p class="muted">Room 1 to Room 4 · First Come, First Served</p>
                        <p>The first available doctor handles either your Outpatient consultation or Medical Checkup report once clinic screening is complete.</p>
                    </div>

                    <div class="panel">
                        <div class="panel-title">
                            <h3>Today's 2-Hour Booking Windows</h3>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="appointment_date">Date</label>
                                <input id="appointment_date" type="date" value="{{ $today }}" readonly>
                                <p class="muted">Monday to Saturday · 8:00 AM – 10:00 PM (max 10 patients per slot).</p>
                            </div>
                            <div class="field">
                                <label for="slot_window">Available 2-hour slot</label>
                                <select id="slot_window" class="booking-slot-select" name="slot_window" required aria-describedby="slotWindowHelp">
                                    <option value="">Choose an open 2-hour slot</option>
                                    @foreach (($availableWindows ?? []) as $window)
                                        <option value="{{ $window['key'] }}" @selected(old('slot_window') === $window['key'])>
                                            {{ $window['label'] }} ({{ $window['remaining'] }}/{{ $window['capacity'] }} slots left)
                                        </option>
                                    @endforeach
                                </select>
                                <p class="muted" id="slotWindowHelp">Only open slots with available capacity (under 10 patients) are shown. Full or past windows close automatically.</p>
                            </div>
                        </div>

                        @if (!empty($slotWindows))
                            <div class="slot-window-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:8px;margin-top:12px;">
                                @foreach ($slotWindows as $window)
                                    <div style="border:1px solid {{ $window['is_available'] ? '#d7e6dc' : '#f1d5dc' }};background:{{ $window['is_available'] ? '#f6fbf7' : '#fdf5f7' }};border-radius:10px;padding:8px 10px;">
                                        <strong style="display:block;font-size:.82rem;">{{ $window['label'] }}</strong>
                                        <span class="muted" style="font-size:.76rem;">
                                            @if ($window['is_full'])
                                                Closed (10/10 Full)
                                            @elseif ($window['is_past'])
                                                Closed (Ended)
                                            @elseif (! $window['is_available'])
                                                Closed
                                            @else
                                                Open · {{ $window['booked'] }}/{{ $window['capacity'] }} booked
                                            @endif
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <details style="margin-top:12px;">
                            <summary class="muted" style="cursor:pointer;font-size:.82rem;">Optional: select exact arrival time</summary>
                            <div class="field" style="margin-top:8px;">
                                <label for="appointment_time">Exact time slot (optional)</label>
                                <select id="appointment_time" class="booking-slot-select" name="appointment_time" aria-describedby="slotHelp">
                                    <option value="">Use selected 2-hour window</option>
                                    @foreach ($timeSlots as $slot)
                                        <option value="{{ $slot }}" @selected(old('appointment_time') === $slot)>{{ $slot }}</option>
                                    @endforeach
                                </select>
                                <p class="muted" id="slotHelp">08:00–23:00 (Malaysia time). Leave blank to use your 2-hour window above.</p>
                            </div>
                        </details>
                    </div>
                </aside>
            </div>
        </section>

        <button class="btn btn-primary" type="submit"><i data-lucide="check" aria-hidden="true"></i> Confirm Booking</button>
    </form>
    @endif

    <section class="panel" id="booking-closed-notice" hidden role="status"><h2>Bookings are closed</h2><p>Please return on the next clinic day from 8:00 AM (Malaysia time).</p></section>
    <script>
        const serviceTypeSelect = document.getElementById('service_type');
        const serviceFlowPreview = document.getElementById('serviceFlowPreview');
        const flowDescriptions = {
            outpatient: 'Outpatient Flow: Booking -> QR Check-In -> Height & Weight -> Temperature -> Consultation -> Payment -> Medicine -> Complete',
            medical_checkup: 'Medical Checkup Flow: Booking -> QR Check-In -> Height & Weight -> Temperature -> Blood Pressure -> Urine Test -> Eyes Test -> Colour Blindness -> Consultation -> Payment -> Medicine -> Complete',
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

        const bookedSlots = @json($bookedSlots);
        const today = @json($today);
        const slotSelect = document.getElementById('appointment_time');
        const windowSelect = document.getElementById('slot_window');
        if (slotSelect) {
            const serverNow = new Date(@json(now()->toIso8601String())).getTime();
            const loadedAt = performance.now();
            const loadedWallTime = Date.now();
            const refreshSlots = () => {
                const currentTime = serverNow + Math.max(performance.now() - loadedAt, Date.now() - loadedWallTime);
                const closingTime = new Date(`${today}T23:00:00+08:00`).getTime();
                if (currentTime >= closingTime) {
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
