@extends('layouts.app')

@section('title', 'Admin Profile & Settings - Blossom Clinic')
@section('eyebrow', 'Admin Account')
@section('page_title', 'Account & Settings')

@section('content')
    @php ob_start(); @endphp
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
            <div class="field"><label>Admin Name (Full Name)</label><input name="admin_name" value="{{ old('admin_name', $admin->admin_name) }}" required></div>
            <div class="field"><label>Display Name (Website · Letters Only)</label><input name="display_name" value="{{ old('display_name', auth()->user()->display_name) }}" placeholder="e.g. Haziq" pattern="[A-Za-z]+( [A-Za-z]+)*" title="Letters and spaces only, no numbers or symbols"><small class="muted">Shown in top bar &amp; greeting (letters only).</small></div>
            <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $admin->email) }}" required></div>
            <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $admin->phone_number) }}"></div>
        </div>
        <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Profile</button>
    </form>
    @php $profileFormHtml = ob_get_clean(); @endphp

    @include('partials.profile-settings-shell', ['profileFormHtml' => $profileFormHtml])
@endsection
