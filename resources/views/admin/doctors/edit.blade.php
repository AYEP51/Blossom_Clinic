@extends('layouts.app')

@section('title', 'Update Doctor - Blossom Clinic')
@section('eyebrow', 'Admin / Update Doctor')
@section('page_title', 'Update Doctor Detail')

@section('content')
    {{-- Edit doctor page: admin updates existing doctor account information. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Doctor Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.doctors.update', $doctor) }}" onsubmit="return confirm('Do you want to update this doctor information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Personal, Clinical Profile &amp; Room</th></tr>
                        <tr>
                            <th><label for="dr_name">Full Name</label></th>
                            <td>
                                <input id="dr_name" name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required>
                                @error('doctor_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="dr_ic">IC Number</label></th>
                            <td>
                                <input id="dr_ic" name="ic_number" value="{{ old('ic_number', $doctor->ic_number) }}" placeholder="e.g. 900514-10-5432" maxlength="14">
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="dr_phone">Phone Number</label></th>
                            <td>
                                <input id="dr_phone" name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" placeholder="e.g. 012-3456789" required>
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="dr_email">Email</label></th>
                            <td>
                                <input id="dr_email" name="email" type="email" value="{{ old('email', $doctor->email) }}" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="dr_gender">Gender</label></th>
                            <td>
                                <select id="dr_gender" name="gender">
                                    <option value="">Select gender</option>
                                    <option value="Male" @selected(old('gender', $doctor->gender) === 'Male')>Male</option>
                                    <option value="Female" @selected(old('gender', $doctor->gender) === 'Female')>Female</option>
                                    <option value="Other" @selected(old('gender', $doctor->gender) === 'Other')>Other</option>
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="dr_dob">Date of Birth</label></th>
                            <td>
                                <input id="dr_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $doctor->date_of_birth?->format('Y-m-d')) }}">
                                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="dr_spec">Specialization</label></th>
                            <td>
                                <input id="dr_spec" name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required>
                                @error('specialization') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="dr_room">Room</label></th>
                            <td>
                                <input id="dr_room" name="room" value="{{ old('room', $doctor->room) }}" required>
                                @error('room') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="dr_address">Address</label></th>
                            <td colspan="3">
                                <input id="dr_address" name="address" value="{{ old('address', $doctor->address) }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note"><strong>Password restricted:</strong> Admins cannot edit or reset a doctor's password. Doctors manage their own password under Profile &rarr; Security.</p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
