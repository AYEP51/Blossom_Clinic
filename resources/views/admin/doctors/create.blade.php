@extends('layouts.app')

@section('title', 'Create Doctor - Blossom Clinic')
@section('eyebrow', 'Admin / Doctor Account')
@section('page_title', 'Create Doctor')

@section('content')
    {{-- Create doctor page: compact single-screen table form to register a new doctor account. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div>
                    <h2 style="margin:0;">New Doctor Account</h2>
                    <span class="muted" style="font-size:.73rem;">Creates doctor portal login, specialization &amp; consultation room assignment.</span>
                </div>
            </div>
            <span class="status-pill pill-compact success">Single-Screen Form</span>
        </div>

        <form class="form-stack" method="POST" action="{{ route('admin.doctors.store') }}">
            @csrf
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Personal, Clinical Profile &amp; Room</th></tr>
                        <tr>
                            <th><label for="doc_name">Full Name</label></th>
                            <td>
                                <input id="doc_name" name="doctor_name" value="{{ old('doctor_name') }}" placeholder="e.g. Dr. Aina Zahra" required>
                                @error('doctor_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="doc_ic">IC Number</label></th>
                            <td>
                                <input id="doc_ic" name="ic_number" value="{{ old('ic_number') }}" placeholder="e.g. 900514-10-5432" maxlength="14">
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="doc_phone">Phone Number</label></th>
                            <td>
                                <input id="doc_phone" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 012-3456789" required>
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="doc_email">Email (Gmail)</label></th>
                            <td>
                                <input id="doc_email" name="email" type="email" value="{{ old('email') }}" placeholder="doctor@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example doctor@gmail.com" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="doc_gender">Gender</label></th>
                            <td>
                                <select id="doc_gender" name="gender">
                                    <option value="">Select gender</option>
                                    @foreach (['Male', 'Female', 'Other'] as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="doc_dob">Date of Birth</label></th>
                            <td>
                                <input id="doc_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}">
                                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="doc_spec">Specialization</label></th>
                            <td>
                                <input id="doc_spec" name="specialization" value="{{ old('specialization') }}" placeholder="e.g. General Practitioner" required>
                                @error('specialization') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="doc_room">Room</label></th>
                            <td>
                                <input id="doc_room" name="room" value="{{ old('room') }}" placeholder="e.g. Room 1" required>
                                @error('room') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="doc_address">Address</label></th>
                            <td colspan="3">
                                <input id="doc_address" name="address" value="{{ old('address') }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note">
                <strong>Password protected:</strong> A secure random password is automatically generated when creating this account. Admins cannot set, view, or change user passwords — the doctor can set their own password anytime using <strong>Forgot Password</strong> via their registered Gmail.
            </p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> Create Doctor Account</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
