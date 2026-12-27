@extends('layouts.app')

@section('title', 'Create Staff - Blossom Clinic')
@section('eyebrow', 'Admin / Staff & IoT / Create')
@section('page_title', 'Create Staff Account')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div>
                    <h2 style="margin:0;">Add Reception &amp; Screening Staff</h2>
                    <span class="muted" style="font-size:.73rem;">Creates a login for the IoT QR scanner, sensors &amp; clinical screening station.</span>
                </div>
            </div>
            <span class="status-pill pill-compact success">Single-Screen Form</span>
        </div>

        <form class="form-stack" method="POST" action="{{ route('admin.staff.store') }}" enctype="multipart/form-data">
            @csrf
            @include('partials.avatar-picker')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Staff Personal Details &amp; IoT Station Profile</th></tr>
                        <tr>
                            <th><label for="st_name">Full Name</label></th>
                            <td>
                                <input id="st_name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Siti Nurhaliza">
                                @error('name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_display">Display Name</label></th>
                            <td>
                                <input id="st_display" name="display_name" value="{{ old('display_name') }}" placeholder="e.g. Siti (letters only)" pattern="[A-Za-z]+( [A-Za-z]+)*">
                                @error('display_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_ic">IC Number</label></th>
                            <td>
                                <input id="st_ic" name="ic_number" value="{{ old('ic_number') }}" placeholder="e.g. 960514-10-5432" maxlength="14">
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_phone">Phone Number</label></th>
                            <td>
                                <input id="st_phone" name="phone_number" value="{{ old('phone_number') }}" placeholder="e.g. 012-3456789">
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_email">Email</label></th>
                            <td>
                                <input id="st_email" name="email" type="email" value="{{ old('email') }}" required placeholder="e.g. siti.staff@gmail.com">
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_gender">Gender</label></th>
                            <td>
                                <select id="st_gender" name="gender">
                                    <option value="">Select gender</option>
                                    @foreach (['Male', 'Female', 'Other'] as $gender)
                                        <option value="{{ $gender }}" @selected(old('gender') === $gender)>{{ $gender }}</option>
                                    @endforeach
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_dob">Date of Birth</label></th>
                            <td>
                                <input id="st_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}">
                                @error('date_of_birth') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_avatar">Upload Photo</label></th>
                            <td>
                                <input id="st_avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                                @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_address">Address</label></th>
                            <td colspan="3">
                                <input id="st_address" name="address" value="{{ old('address') }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note">
                <strong>Password protected:</strong> A secure random password is automatically generated when creating this account. Admins cannot set, view, or change user passwords — the staff member can set their own password anytime using <strong>Forgot Password</strong> via their registered Gmail.
            </p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> Create Staff Account</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
