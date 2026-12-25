@extends('layouts.app')

@section('title', 'Update Queue - Blossom Clinic')
@section('eyebrow', 'Admin / Update Queue')
@section('page_title', 'Update Queue Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.queue.show', $queue) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Queue Detail · {{ $queue->appointment->patient->patient_name }}</h2>
            </div>
            <span class="status-pill pill-compact">{{ $queue->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</span>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.queue.update', $queue) }}" onsubmit="return confirm('Do you want to update this queue information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th>Patient</th>
                            <td>{{ $queue->appointment?->patient?->patient_name ?? '—' }}</td>
                            <th>Doctor</th>
                            <td>{{ $queue->appointment?->doctor?->doctor_name ?? 'Waiting pool' }}</td>
                        </tr>
                        <tr>
                            <th><label for="q_num">Queue Number</label></th>
                            <td><input id="q_num" name="queue_number" value="{{ old('queue_number', $queue->queue_number) }}"></td>
                            <th><label for="q_status">Status</label></th>
                            <td>
                                <select id="q_status" name="queue_status" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('queue_status', $queue->queue_status) === $status)>{{ str_replace('_', ' ', $status) }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="q_room">Room</label></th>
                            <td colspan="3"><input id="q_room" name="room" value="{{ old('room', $queue->room) }}" required></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.queue.show', $queue) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
