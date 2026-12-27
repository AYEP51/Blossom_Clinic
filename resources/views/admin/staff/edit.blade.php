@extends('layouts.app')

@section('title', 'Edit Staff - Blossom Clinic')
@section('eyebrow', 'Admin / Staff & IoT / Update')
@section('page_title', 'Update Staff Account')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.show', $staff) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Staff Detail · {{ $staff->name }} <span class="muted">(#{{ $staff->id }})</span></h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.staff.update', $staff) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr class="kv-section-row"><th colspan="4">Staff Personal Details &amp; IoT Station Profile</th></tr>
                        <tr>
                            <th><label for="st_name">Full Name</label></th>
                            <td>
                                <input id="st_name" name="name" value="{{ old('name', $staff->name) }}" required>
                                @error('name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_display">Display Name</label></th>
                            <td>
                                <input id="st_display" name="display_name" value="{{ old('display_name', $staff->display_name) }}" placeholder="e.g. Siti (letters only)" pattern="[A-Za-z]+( [A-Za-z]+)*">
                                @error('display_name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_ic">IC Number</label></th>
                            <td>
                                <input id="st_ic" name="ic_number" value="{{ old('ic_number', $staff->ic_number) }}" placeholder="e.g. 960514-10-5432" maxlength="14">
                                @error('ic_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_phone">Phone Number</label></th>
                            <td>
                                <input id="st_phone" name="phone_number" value="{{ old('phone_number', $staff->phone_number) }}" placeholder="e.g. 012-3456789">
                                @error('phone_number') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_email">Email</label></th>
                            <td>
                                <input id="st_email" type="email" name="email" value="{{ old('email', $staff->email) }}" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_gender">Gender</label></th>
                            <td>
                                <select id="st_gender" name="gender">
                                    <option value="">Select gender</option>
                                    <option value="Male" @selected(old('gender', $staff->gender) === 'Male')>Male</option>
                                    <option value="Female" @selected(old('gender', $staff->gender) === 'Female')>Female</option>
                                    <option value="Other" @selected(old('gender', $staff->gender) === 'Other')>Other</option>
                                </select>
                                @error('gender') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_dob">Date of Birth</label></th>
                            <td>
                                <input id="st_dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $staff->date_of_birth?->format('Y-m-d')) }}">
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
                                <input id="st_address" name="address" value="{{ old('address', $staff->address) }}" placeholder="e.g. No. 12, Jalan Harmoni 2, 40000 Shah Alam, Selangor">
                                @error('address') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note">
                <strong>Password restricted:</strong> Admins cannot edit or change a staff member's password. Staff manage their own password under Profile &rarr; Security.
            </p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.show', $staff) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
