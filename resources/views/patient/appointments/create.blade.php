@extends('layouts.app')

@section('title', 'Book Appointment - Blossom Clinic')
@section('eyebrow', 'Good morning,')
@section('page_title', 'Book Appointment')

@section('content')
    <form class="grid" method="POST" action="{{ route('patient.appointments.store') }}">
        @csrf

        <section class="panel">
            <div class="panel-title">
                <h2>Book Appointment &amp; Symptom Pre-Check</h2>
            </div>
            <div class="stepper" style="--steps:3">
                <div class="step active">1. Select Doctor</div>
                <div class="step active">2. Symptom Pre-Check</div>
                <div class="step">3. Review &amp; Confirm</div>
            </div>

            <div class="two-column">
                <div class="grid">
                    <div class="field">
                        <label for="doctor_id">Select Doctor</label>
                        <select id="doctor_id" name="doctor_id" required>
                            @foreach ($doctors as $doctor)
                                <option value="{{ $doctor->id }}" @selected(old('doctor_id') == $doctor->id)>
                                    {{ $doctor->doctor_name }} - {{ $doctor->specialization }}
                                </option>
                            @endforeach
                        </select>
                    </div>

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
                            <h3>Doctor Recommendation</h3>
                        </div>
                        @php $recommended = $doctors->first(); @endphp
                        @if ($recommended)
                            <h2>{{ $recommended->doctor_name }}</h2>
                            <p class="muted">{{ $recommended->specialization }}</p>
                            <p>Common symptoms for selected blossom cases are matched with this doctor.</p>
                        @endif
                    </div>

                    <div class="panel">
                        <div class="panel-title">
                            <h3>Your Appointment Details</h3>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label for="appointment_date">Date</label>
                                <input id="appointment_date" name="appointment_date" type="date" value="{{ old('appointment_date', now()->addDay()->format('Y-m-d')) }}" required>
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
                                <p class="muted" id="slotHelp">Booked slots are disabled automatically for the selected date.</p>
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
        const dateInput = document.querySelector('[name="appointment_date"]');
        const timeInputs = document.querySelectorAll('[name="appointment_time"]');
        const refreshSlots = () => {
            const taken = bookedSlots[dateInput.value] || [];
            timeInputs.forEach((input) => {
                const isTaken = taken.includes(input.value);
                input.disabled = isTaken;
                input.closest('.radio-tile').classList.toggle('is-disabled', isTaken);
                if (isTaken && input.checked) {
                    input.checked = false;
                }
            });
        };

        dateInput.addEventListener('change', refreshSlots);
        refreshSlots();
    </script>
@endsection
