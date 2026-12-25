@extends('layouts.app')

@section('title', 'Update Doctor - Blossom Clinic')
@section('eyebrow', 'Admin / Update Doctor')
@section('page_title', 'Update Doctor Detail')

@section('content')
    {{-- Edit doctor page: admin updates existing doctor account information. --}}
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Doctor Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.doctors.update', $doctor) }}" onsubmit="return confirm('Do you want to update this doctor information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th><label for="dr_name">Name</label></th>
                            <td><input id="dr_name" name="doctor_name" value="{{ old('doctor_name', $doctor->doctor_name) }}" required></td>
                            <th><label for="dr_spec">Specialization</label></th>
                            <td><input id="dr_spec" name="specialization" value="{{ old('specialization', $doctor->specialization) }}" required></td>
                        </tr>
                        <tr>
                            <th><label for="dr_phone">Phone</label></th>
                            <td><input id="dr_phone" name="phone_number" value="{{ old('phone_number', $doctor->phone_number) }}" required></td>
                            <th><label for="dr_email">Email</label></th>
                            <td><input id="dr_email" name="email" type="email" value="{{ old('email', $doctor->email) }}" required></td>
                        </tr>
                        <tr>
                            <th><label for="dr_room">Room</label></th>
                            <td colspan="3"><input id="dr_room" name="room" value="{{ old('room', $doctor->room) }}" required></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="kv-inline-note" role="note"><strong>Password restricted:</strong> Admins cannot edit or reset a doctor's password.</p>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.doctors.show', $doctor) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
