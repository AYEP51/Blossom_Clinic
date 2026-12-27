@extends('layouts.app')

@section('title', 'Update Patient - Blossom Clinic')
@section('eyebrow', 'Admin / Update Patient')
@section('page_title', 'Update Patient Detail')

@section('content')
    {{-- Edit patient page: admin updates existing patient account information. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.show', $patient) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Patient Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.patients.update', $patient) }}" onsubmit="return confirm('Do you want to update this patient information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Personal &amp; Identity Details</th></tr>
                        <tr>
                            <th><label for="pt_name">Full Name</label></th>
                            <td>
                                <input id="pt_name" name="patient_name" value="{{ old('patient_name', $patient->patient_name) }}" required>
                                @error('patient_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_ic">IC Number</label></th>
                            <td>
                                <input id="pt_ic" name="ic_number" value="{{ old('ic_number', $patient->ic_number) }}" placeholder="e.g. 990514-10-5432" required>
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_phone">Phone Number</label></th>
                            <td>
                                <input id="pt_phone" name="phone_number" value="{{ old('phone_number', $patient->phone_number) }}" placeholder="e.g. 012-3456789" required>
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_email">Email</label></th>
                            <td>
                                <input id="pt_email" name="email" type="email" value="{{ old('email', $patient->email) }}" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_gender">Gender</label></th>
                            <td>
                                <select id="pt_gender" name="gender" required>
                                    <option value="Male" @selected(old('gender', $patient->gender) === 'Male')>Male</option>
                                    <option value="Female" @selected(old('gender', $patient->gender) === 'Female')>Female</option>
                                    <option value="Other" @selected(old('gender', $patient->gender) === 'Other')>Other</option>
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_dob">Date of Birth</label></th>
                            <td>
                                <input id="pt_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}">
                                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_address">Address</label></th>
                            <td colspan="3">
                                <input id="pt_address" name="address" value="{{ old('address', $patient->address) }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note">
                <strong>Password restricted:</strong> Admins cannot edit or change a patient's password. Patients manage their own password under Profile &rarr; Security.
            </p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.show', $patient) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
