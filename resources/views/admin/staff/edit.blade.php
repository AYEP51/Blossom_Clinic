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
                        <tr>
                            <th><label for="st_name">Full Name</label></th>
                            <td>
                                <input id="st_name" name="name" value="{{ old('name', $staff->name) }}" required>
                                @error('name') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                            <th><label for="st_email">Email</label></th>
                            <td>
                                <input id="st_email" type="email" name="email" value="{{ old('email', $staff->email) }}" required>
                                @error('email') <span class="field-error">{{ $message }}</span> @enderror
                            </td>
                        </tr>
                        <tr>
                            <th><label for="st_avatar">Upload Photo</label></th>
                            <td colspan="3"><input id="st_avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></td>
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
