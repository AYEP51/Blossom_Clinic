@extends('layouts.app')

@section('title', 'Create Staff - Blossom Clinic')
@section('eyebrow', 'Admin / Staff & IoT / Create')
@section('page_title', 'Create Staff Account')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <div>
                <h2>Add Reception &amp; Screening Staff</h2>
                <p class="muted" style="margin:2px 0 0;font-size:.78rem;">Create a new login for the IoT QR scanner, sensor, and clinical screening station.</p>
            </div>
            <a class="btn btn-secondary btn-small" href="{{ route('admin.staff.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back to Staff List</a>
        </div>

        <form class="form-stack" method="POST" action="{{ route('admin.staff.store') }}" enctype="multipart/form-data">
            @csrf
            @include('partials.avatar-picker')
            <div class="form-grid">
                <div class="field">
                    <label>Full Name</label>
                    <input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Siti Nurhaliza">
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Email</label>
                    <input name="email" type="email" value="{{ old('email') }}" required placeholder="e.g. siti.staff@gmail.com">
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Password (min 8 chars · A–Z, a–z, 0–9 &amp; symbol)</label>
                    <input name="password" type="password" required minlength="10">
                    @error('password') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Confirm Password</label>
                    <input name="password_confirmation" type="password" required>
                </div>
                <div class="field full">
                    <label>Upload Photo (optional)</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> Create Staff Account</button>
                <a class="btn btn-secondary" href="{{ route('admin.staff.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
