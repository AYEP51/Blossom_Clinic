@extends('layouts.app')

@section('title', 'Book Appointment - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Book Appointment')

@section('content')
    {{-- Booking page: patient chooses today's time slot and selects symptoms. --}}
    <form class="grid" method="POST" action="{{ route('patient.appointments.store') }}">
        @csrf

        <section class="panel">
            <div class="panel-title">
                <h2>Book Appointment &amp; Symptom Pre-Check</h2>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step active">1. Symptom Pre-Check</div>
                <div class="step active">2. Today's Slot</div>
                <div class="step">3. Pay &amp; Join Queue</div>
            </div>

            <div class="two-column">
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
                                <label>Time-slot</label>
                                <div class="time-grid">
                                    @foreach ($timeSlots as $slot)
                                        <label class="radio-tile">
                                            <input type="radio" name="appointment_time" value="{{ $slot }}" @checked(old('appointment_time', '10:30') === $slot)>
                                            <span>{{ \Carbon\Carbon::parse($slot)->format('g:i A') }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <p class="muted" id="slotHelp">Booked slots are disabled automatically for today.</p>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </section>

        <button class="btn btn-primary" type="submit">Confirm</button>
    </form>

    <script>
        const bookedSlots = @json($bookedSlots);
        const today = @json($today);
        const timeInputs = document.querySelectorAll('[name="appointment_time"]');
        const refreshSlots = () => {
            const taken = bookedSlots[today] || [];
            timeInputs.forEach((input) => {
                const isTaken = taken.includes(input.value);
                input.disabled = isTaken;
                input.closest('.radio-tile').classList.toggle('is-disabled', isTaken);
                if (isTaken && input.checked) {
                    input.checked = false;
                }
            });
        };

        refreshSlots();
    </script>
@endsection
