@extends('layouts.app')

@section('title', 'Admin Profile - Blossom Clinic')
@section('eyebrow', 'Admin Account')
@section('page_title', 'Edit Profile')

@section('content')
    <section class="panel">
        <div class="panel-title">
            <h2>Admin Profile</h2>
            <span class="status-pill success">Clinic administrator</span>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.profile.update') }}">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field"><label>Admin Name</label><input name="admin_name" value="{{ old('admin_name', $admin->admin_name) }}" required></div>
                <div class="field"><label>Email Address</label><input name="email" type="email" value="{{ old('email', $admin->email) }}" required></div>
                <div class="field"><label>Phone Number</label><input name="phone_number" value="{{ old('phone_number', $admin->phone_number) }}"></div>
            </div>
            <button class="btn btn-primary" type="submit">Save Profile</button>
        </form>
    </section>
@endsection
