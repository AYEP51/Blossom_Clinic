@extends('layouts.app')

@section('title', 'Create Patient - Blossom Clinic')
@section('eyebrow', 'Admin / Patient Account')
@section('page_title', 'Create Patient')

@section('content')
    {{-- Create patient page: admin registers a new patient account into database. --}}
    <section class="panel">
        <div class="panel-title">
            <h2>New Patient Account</h2>
            <a class="btn btn-secondary btn-small" href="{{ route('admin.patients.index') }}"><i data-lucide="arrow-left"></i> Back</a>
        </div>

        <!-- Admin create-patient form: saves both users table login data and patients table profile data. -->
        <form class="form-grid" method="POST" action="{{ route('admin.patients.store') }}">
            @csrf
            <div class="field">
                <label>Full Name</label>
                <input name="patient_name" value="{{ old('patient_name') }}" placeholder="Nur Aisyah" required>
                @error('patient_name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>IC / Passport</label>
                <input name="ic_number" value="{{ old('ic_number') }}" placeholder="010203101234" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" title="Enter 12 IC digits without hyphens" required>
                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Phone Number</label>
                <input name="phone_number" value="{{ old('phone_number') }}" placeholder="0123456789" required>
                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Email</label>
                <input name="email" type="email" value="{{ old('email') }}" placeholder="patient@gmail.com" pattern="^[A-Za-z0-9._%+\-]+@gmail\.com$" title="Please insert a Gmail address, for example patient@gmail.com" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Gender</label>
                <select name="gender" required>
                    @foreach (['Male', 'Female', 'Other'] as $gender)
                        <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                    @endforeach
                </select>
                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Date of Birth</label>
                <input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}">
                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field full">
                <label>Address</label>
                <textarea name="address" placeholder="Patient home address">{{ old('address') }}</textarea>
                @error('address') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Password</label>
                <input name="password" type="password" required>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label>Confirm Password</label>
                <input name="password_confirmation" type="password" required>
            </div>
            <div class="field full action-bar" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <button class="btn btn-primary" type="submit"><i data-lucide="save"></i> Create Patient Account</button>
                <a class="btn btn-secondary" href="{{ route('admin.patients.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
