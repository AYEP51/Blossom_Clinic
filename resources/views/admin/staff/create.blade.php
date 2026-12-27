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
                        <tr class="kv-section-row"><th colspan="4">Staff Identity &amp; IoT Station Login</th></tr>
                        <tr>
                            <th><label for="st_name">Full Name</label></th>
                            <td>
                                <input id="st_name" name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Siti Nurhaliza">
                                @error('name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_email">Email</label></th>
                            <td>
                                <input id="st_email" name="email" type="email" value="{{ old('email') }}" required placeholder="e.g. siti.staff@gmail.com">
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_password">Password</label></th>
                            <td>
                                <input id="st_password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Min 8 chars · A–Z, a–z, 0–9 &amp; symbol">
                                @error('password') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_password_confirm">Confirm Password</label></th>
                            <td>
                                <input id="st_password_confirm" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password" placeholder="Re-enter password">
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_avatar">Upload Photo</label></th>
                            <td colspan="3">
                                <input id="st_avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
                                @error('avatar') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="user-plus" aria-hidden="true"></i> Create Staff Account</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.staff.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
