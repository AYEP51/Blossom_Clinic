@extends('layouts.app')
@section('title', 'Edit Staff · Blossom Clinic')
@section('eyebrow', 'Administration / Staff & IoT')
@section('page_title', 'Edit Staff Account')
@section('content')
<section class="panel"><div class="panel-title"><h2>{{ $staff->name }}</h2><a class="btn btn-secondary btn-small" href="{{ route('admin.staff.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a></div>
    <form class="form-stack" method="POST" action="{{ route('admin.staff.update', $staff) }}" enctype="multipart/form-data">@csrf @method('PUT')
        @include('partials.avatar-picker')
        <div class="form-grid"><div class="field"><label>Upload own photo</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></div><div class="field"><label>Full name</label><input name="name" value="{{ old('name', $staff->name) }}" required></div><div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', $staff->email) }}" required></div><div class="field"><label>New password (optional)</label><input type="password" name="password" minlength="10"></div><div class="field"><label>Confirm new password</label><input type="password" name="password_confirmation"></div></div>
        <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save staff changes</button>
    </form>
</section>
@endsection
