@extends('layouts.app')

@section('title', 'Edit Staff - Blossom Clinic')
@section('eyebrow', 'Admin / Staff & IoT / Update')
@section('page_title', 'Update Staff Account')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div>
                <h2>{{ $staff->name }} <span class="muted">(#{{ $staff->id }})</span></h2>
                <p class="muted" style="margin:2px 0 0;font-size:.78rem;">Update staff profile details and avatar.</p>
            </div>
            <a class="btn btn-secondary btn-small" href="{{ route('admin.staff.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.staff.update', $staff) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.avatar-picker')
            <div class="form-grid">
                <div class="field">
                    <label>Full Name</label>
                    <input name="name" value="{{ old('name', $staff->name) }}" required>
                    @error('name') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ old('email', $staff->email) }}" required>
                    @error('email') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <div class="field full">
                    <label>Upload Own Photo (optional)</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>
            <p class="muted" role="note" style="margin:4px 0;padding:8px 12px;border-radius:10px;border:1px solid #f0cde0;background:#fff8fb;">
                <strong>Password restricted:</strong> Admins cannot edit or change a staff member's password. Staff manage their own password under Profile &rarr; Security.
            </p>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Staff Changes</button>
                <a class="btn btn-secondary" href="{{ route('admin.staff.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
