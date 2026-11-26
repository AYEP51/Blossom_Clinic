@extends('layouts.app')

@section('title', 'Book Appointment - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Book Appointment')

@section('content')
    {{-- Booking page: patient chooses an available time slot today. --}}
    @if (empty($timeSlots))
        <section class="panel"><h2>No booking slots left today</h2><p class="muted">Please return on the next clinic day for available same-day slots. Blossom Clinic accepts bookings Monday to Saturday, 08:00–23:30.</p><a class="btn btn-secondary" href="{{ route('patient.appointments.index') }}">View my appointments</a></section>
    @else
    <form class="grid" method="POST" action="{{ route('patient.appointments.store') }}">
        @csrf

        <section class="panel">
            <div class="panel-title">
                <h2>Book Appointment &amp; Symptom Pre-Check</h2>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step active">1. Symptom Pre-Check</div>
                <div class="step active">2. Today's Slot</div>
                <div class="step">3. Receive your booking QR</div>
            </div>

            <div class="two-column booking-columns">
                <div class="grid">
                    <div>
                        <h3>Symptom Selection</h3>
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
                        <label for="reason">Reason</label>
                        <textarea id="reason" name="reason" placeholder="Consultation for selected symptoms">{{ old('reason') }}</textarea>
                    </div>
                </div>

                <aside class="grid">
                    <div class="panel">
                        <div class="panel-title">
                            <h3>Doctor Assignment</h3>
                        </div>
                        <h2>Assigned by Queue</h2>
                        <p class="muted">Room 1 to Room 4</p>
                        <p>The first available doctor who calls the next patient will receive your queue and consultation details.</p>
                    </div>

                    <div class="panel">
                        <div class="panel-title">
                            <h3>Today's Appointment Details</h3>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="appointment_date">Date</label>
                                <input id="appointment_date" type="date" value="{{ $today }}" readonly>
                                <p class="muted">Blossom Clinic accepts patient queue bookings for today only.</p>
                            </div>
                            <div class="field">
                                <label for="appointment_time">Time slot</label>
                                <select id="appointment_time" class="booking-slot-select" name="appointment_time" required aria-describedby="slotHelp">
                                    <option value="">Choose an available time</option>
                                    @foreach ($timeSlots as $slot)
                                        <option value="{{ $slot }}" @selected(old('appointment_time') === $slot)>{{ $slot }}</option>
                                    @endforeach
                                </select>
                                <p class="muted" id="slotHelp">08:00–23:30. Last appointment: 23:00. Arrive and scan your QR before the chosen time; otherwise the booking is cancelled. Past and booked times are unavailable.</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <button class="btn btn-primary" type="submit">Confirm</button>
    </form>
    @endif

    <script>
        const bookedSlots = @json($bookedSlots);
        const today = @json($today);
        const slotSelect = document.getElementById('appointment_time');
        if (slotSelect) {
            const serverNow = new Date(@json(now()->toIso8601String())).getTime();
            const loadedAt = performance.now();
            const slotHelp = document.getElementById('slotHelp');
            const refreshSlots = () => {
                const earliest = serverNow + (performance.now() - loadedAt) + 10 * 60 * 1000;
                const taken = bookedSlots[today] || [];
                [...slotSelect.options].filter((option) => option.value).forEach((option) => {
                    const slotTime = new Date(`${today}T${option.value}:00+08:00`).getTime();
                    if (taken.includes(option.value) || slotTime <= earliest) option.remove();
                });
                if (slotSelect.options.length === 1) {
                    slotHelp.textContent = 'No slots left today. Please return on the next clinic day.';
                    slotSelect.disabled = true;
                }
            };
            refreshSlots();
            window.setInterval(refreshSlots, 15000);
            slotSelect.form.addEventListener('submit', (event) => {
                refreshSlots();
                if (!slotSelect.value || slotSelect.disabled) {
                    event.preventDefault();
                    slotSelect.reportValidity();
                }
            });
        }
    </script>
@endsection
