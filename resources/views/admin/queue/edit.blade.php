@extends('layouts.app')

@section('title', 'Update Queue - Blossom Clinic')
@section('eyebrow', 'Admin / Update Queue')
@section('page_title', 'Update Queue Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.queue.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">{{ $queue->appointment->patient->patient_name }}</h2>
            </div>
            <span class="status-pill">{{ $queue->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</span>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.queue.update', $queue) }}" onsubmit="return confirm('Do you want to update this queue information?')">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="field"><label>Queue Number</label><input name="queue_number" value="{{ old('queue_number', $queue->queue_number) }}"></div>
                <div class="field">
                    <label>Status</label>
                    <select name="queue_status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('queue_status', $queue->queue_status) === $status)>{{ str_replace('_', ' ', $status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Room</label><input name="room" value="{{ old('room', $queue->room) }}" required></div>
            </div>
            <div class="action-bar">
                <button class="btn btn-primary" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save Queue Detail</button>
                <a class="btn btn-secondary" href="{{ route('admin.queue.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
