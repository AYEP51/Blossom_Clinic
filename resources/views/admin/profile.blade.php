@extends('layouts.app')

@section('title', 'Admin Profile - Blossom Clinic')
@section('eyebrow', 'Admin Account')
@section('page_title', 'Edit Profile')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Admin Profile</h2>
            <a class="btn btn-secondary btn-small" href="{{ route('admin.dashboard') }}"><i data-lucide="arrow-left"></i> Back</a>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="profile-editor">
                <div class="avatar-preview">
                    @if ($admin->avatar)
                        <img src="{{ asset($admin->avatar) }}" alt="{{ $admin->admin_name }}">
                    @else
                        <span>{{ collect(explode(' ', $admin->admin_name))->filter()->map(fn ($part) => substr($part, 0, 1))->take(2)->implode('') }}</span>
                    @endif
                </div>
                <div class="field">
                    <label>Profile Picture</label>
                    <input name="avatar" type="file" accept="image/png,image/jpeg,image/webp">
                    @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-grid">
                <div class="field"><label>Admin Name</label><input name="admin_name" value="{{ old('admin_name', $admin->admin_name) }}" required></div>
                <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $admin->email) }}" required></div>
                <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $admin->phone_number) }}"></div>
            </div>
            @if ($admin->user?->google_id)
                <div class="alert-toast info">
                    <i data-lucide="badge-check"></i>
                    <p>This account uses Google sign-in. Password changes are managed from the admin's Google Account.</p>
                </div>
            @else
                <div class="section-divider"></div>
                <div class="panel-title">
                    <h2>Security Settings</h2>
                </div>
                <div class="form-grid">
                    <div class="field"><label>Current Password</label><input name="current_password" type="password" autocomplete="current-password"></div>
                    <div class="field"><label>New Password</label><input name="password" type="password" autocomplete="new-password"></div>
                    <div class="field"><label>Confirm New Password</label><input name="password_confirmation" type="password" autocomplete="new-password"></div>
                </div>
            @endif
            <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button>
        </form>
    </section>
    @include('partials.profile-account-extras')
@endsection
