@extends('layouts.app')

@section('title', 'Update Payment - Blossom Clinic')
@section('eyebrow', 'Admin / Update Payment')
@section('page_title', 'Update Payment Detail')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div class="panel-title-lead">
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.payments.show', $payment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <h2 style="margin:0;">Edit Payment Detail</h2>
            </div>
        </div>
        <form class="form-stack" method="POST" action="{{ route('admin.payments.update', $payment) }}" onsubmit="return confirm('Do you want to update this payment information?')">
            @csrf
            @method('PUT')
            <div class="kv-table-wrap">
                <table class="kv-table">
                    <tbody>
                        <tr>
                            <th>Patient</th>
                            <td>{{ $payment->appointment->patient->patient_name }}</td>
                            <th>Doctor</th>
                            <td>{{ $payment->appointment->doctor?->doctor_name ?? 'Next available doctor' }}</td>
                        </tr>
                        <tr>
                            <th><label for="pay_amount">Amount (RM)</label></th>
                            <td><input id="pay_amount" name="payment_amount" type="number" step="0.01" value="{{ old('payment_amount', $payment->payment_amount) }}" required></td>
                            <th><label for="pay_method">Method</label></th>
                            <td>
                                <select id="pay_method" name="payment_method" required>
                                    @foreach ($methods as $method)
                                        <option value="{{ $method }}" @selected(old('payment_method', $payment->payment_method) === $method)>{{ $method }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th><label for="pay_status">Status</label></th>
                            <td>
                                <select id="pay_status" name="payment_status" required>
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('payment_status', $payment->payment_status) === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <th><label for="pay_date">Payment Date</label></th>
                            <td><input id="pay_date" name="payment_date" type="datetime-local" value="{{ old('payment_date', $payment->payment_date?->format('Y-m-d\TH:i')) }}"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="kv-action-bar">
                <button class="btn btn-primary btn-compact" type="submit"><i data-lucide="save" aria-hidden="true"></i> Save</button>
                <a class="btn btn-secondary btn-compact" href="{{ route('admin.payments.show', $payment) }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
            </div>
        </form>
    </section>
@endsection
