@extends('layouts.app')
@section('title', 'Staff & IoT · Blossom Clinic')
@section('eyebrow', 'Administration / IoT')
@section('page_title', 'Staff & IoT Station')
@section('content')
<div class="grid">
    <section class="panel"><div class="panel-title"><h2>Create staff login</h2></div>
        <p class="muted">Staff accounts open a dedicated QR, camera and measurement dashboard. They cannot access doctor, patient or financial records.</p>
        <form class="form-stack" method="POST" action="{{ route('admin.staff.store') }}" enctype="multipart/form-data">@csrf
            @include('partials.avatar-picker')
            <div class="field"><label>Own photo (optional)</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></div>
            <div class="form-grid"><div class="field"><label>Name</label><input name="name" value="{{ old('name') }}" required maxlength="120"></div><div class="field"><label>Email</label><input name="email" type="email" value="{{ old('email') }}" required></div><div class="field"><label>Password</label><input name="password" type="password" required minlength="10"></div><div class="field"><label>Confirm password</label><input name="password_confirmation" type="password" required></div></div>
            <button class="btn btn-primary"><i data-lucide="plus" aria-hidden="true"></i> Create staff account</button>
        </form>
    </section>
    <section class="panel"><div class="panel-title"><h2>Staff accounts</h2></div>
        @forelse($staff as $member)
            <div class="detail-grid" style="align-items:center;margin-bottom:12px">
                <div class="detail-item"><span>#{{ $member->id }} · Staff</span><strong>@if($member->avatar)<img src="{{ asset($member->avatar) }}" alt="" style="width:40px;height:40px;border-radius:50%;vertical-align:middle;margin-right:8px">@endif {{ $member->name }}</strong></div>
                <div class="detail-item"><span>Email</span><strong>{{ $member->email }}</strong></div>
                <div class="detail-item"><span>Manage</span><div class="action-bar"><a class="btn btn-secondary btn-small" href="{{ route('admin.staff.edit', $member) }}"><i data-lucide="pencil" aria-hidden="true"></i> Edit</a><form method="POST" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Delete this staff login permanently?')">@csrf @method('DELETE')<button class="btn btn-danger btn-small" type="submit"><i data-lucide="trash-2" aria-hidden="true"></i> Delete</button></form></div></div>
            </div>
        @empty<p class="muted">No staff account yet.</p>@endforelse
    </section>
</div>
@endsection
