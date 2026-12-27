@extends('layouts.app')

@section('title', 'Create Patient - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Account')
@section('page_title', 'Create Patient')

@section('content')
    {{-- Create patient page: compact single-screen table form to register a new patient account. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div>
                    <h2 style="margin:0;">New Patient Account</h2>
                    <span class="muted" style="font-size:.73rem;">Creates login access &amp; patient clinical profile in one step.</span>
                </div>
            </div>
            <span class="status-pill pill-compact success">Single-Screen Form</span>
        </div>

        <form class="form-stack" method="POST" action="{{ route('admin.patients.store') }}">
            @csrf
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Personal &amp; Identity Details</th></tr>
                        <tr>
                            <th><label for="pt_name">Full Name</label></th>
                            <td>
                                <input id="pt_name" name="patient_name" value="{{ old('patient_name') }}" placeholder="e.g. Nur Aisyah binti Ahmad" required>
                                @error('patient_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_ic">IC Number</label></th>
                            <td>
                                <input id="pt_ic" name="ic_number" value="{{ old('ic_number') }}" placeholder="e.g. 010203-10-1234 or 12 digits" maxlength="14" required>
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_phone">Phone Number</label></th>
                            <td>
                                <input id="pt_phone" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 012-3456789" required>
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_email">Email (Gmail)</label></th>
                            <td>
                                <input id="pt_email" name="email" type="email" value="{{ old('email') }}" placeholder="patient@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example patient@gmail.com" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_gender">Gender</label></th>
                            <td>
                                <select id="pt_gender" name="gender" required>
                                    @foreach (['Male', 'Female', 'Other'] as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_dob">Date of Birth</label></th>
                            <td>
                                <input id="pt_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}">
                                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pt_address">Address</label></th>
                            <td colspan="3">
                                <input id="pt_address" name="address" value="{{ old('address') }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr class="kv-section-row"><th colspan="4">Account Login Credentials (Min 8 Chars · A–Z, a–z, 0–9 &amp; Symbol)</th></tr>
                        <tr>
                            <th><label for="pt_password">Password</label></th>
                            <td>
                                <input id="pt_password" name="password" type="password" minlength="8" autocomplete="new-password" placeholder="e.g. Blossom@1" required>
                                @error('password') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="pt_password_confirm">Confirm Password</label></th>
                            <td>
                                <input id="pt_password_confirm" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" placeholder="Re-enter password" required>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> Create Patient Account</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.patients.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
