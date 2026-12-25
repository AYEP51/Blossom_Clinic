@extends('layouts.app')

@section('title', 'Update Appointment - Blossom Clinic')
@section('eyebrow', 'Admin / Update Appointment')
@section('page_title', 'Update Appointment Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.appointments.show', $appointment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Appointment Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.appointments.update', $appointment) }}" onsubmit="return confirm('Do you want to update this appointment information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th><label for="ap_patient">Patient</label></th>
                            <td>
                                <select id="ap_patient" name="patient_id" required>
                                    @foreach ($patients as $patient)
                                        <option value="{{ $patient->id }}" @selected(old('patient_id', $appointment->patient_id) == $patient->id)>{{ $patient->patient_name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <th><label for="ap_service">Visit Type</label></th>
                            <td>
                                <select id="ap_service" name="service_type" required>
                                    <option value="outpatient" @selected(old('service_type', $appointment->service_type ?? 'outpatient') === 'outpatient')>Outpatient</option>
                                    <option value="medical_checkup" @selected(old('service_type', $appointment->service_type) === 'medical_checkup')>Medical Checkup</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="ap_doctor">Doctor</label></th>
                            <td>
                                <select id="ap_doctor" name="doctor_id">
                                    <option value="">Assigned by queue</option>
                                    @foreach ($doctors as $doctor)
                                        <option value="{{ $doctor->id }}" @selected(old('doctor_id', $appointment->doctor_id) == $doctor->id)>{{ $doctor->doctor_name }} - {{ $doctor->room }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <th><label for="ap_date">Date</label></th>
                            <td><input id="ap_date" name="appointment_date" type="date" value="{{ old('appointment_date', $appointment->appointment_date->format('Y-m-d')) }}" required></td>
                        </tr>
                        <tr>
                            <th><label for="ap_slot">Slot Window</label></th>
                            <td>
                                <select id="ap_slot" name="slot_window" required>
                                    @foreach (($slotWindows ?? []) as $key => $meta)
                                        <option value="{{ $key }}" @selected(old('slot_window', $selectedSlotWindow ?? null) === $key)>{{ $meta['label'] }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <th><label for="ap_status">Status</label></th>
                            <td>
                                <select id="ap_status" name="appointment_status" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('appointment_status', $appointment->appointment_status) === $status)>{{ str_replace('_', ' ', $status) }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="ap_symptoms">Symptoms</label></th>
                            <td><input id="ap_symptoms" name="symptom_details" value="{{ old('symptom_details', implode(', ', $appointment->symptom_details ?? [])) }}"></td>
                            <th><label for="ap_reason">Reason</label></th>
                            <td><input id="ap_reason" name="reason" value="{{ old('reason', $appointment->reason) }}"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.appointments.show', $appointment) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>

    <section class="panel panel-slim" style="margin-top:16px;">
        <div class="panel-title">
            <h2>Edit Vital Signs &amp; Screening Results</h2>
            <span class="status-pill pill-compact">Auto-Recalculates Status</span>
        </div>
        @include('partials.screening-edit-form', [
            'appointment' => $appointment,
            'actionUrl' => route('admin.appointments.screening.update', $appointment),
        ])
    </section>
@endsection
