@extends('layouts.app')

@section('title', 'FPX Online Banking - Blossom Clinic')
@section('eyebrow', 'Patient / FPX Gateway')
@section('page_title', 'Secure FPX Online Banking')

@section('content')
@php
    $bankMeta = [
        'Maybank2u' => ['code' => 'M2U', 'bg' => '#fbbf24', 'fg' => '#1f1606', 'tag' => 'Malayan Banking Berhad'],
        'CIMB Clicks' => ['code' => 'CIMB', 'bg' => '#dc2626', 'fg' => '#fff', 'tag' => 'CIMB Bank Berhad'],
        'Public Bank' => ['code' => 'PBe', 'bg' => '#b91c1c', 'fg' => '#fff', 'tag' => 'Public Bank Berhad'],
        'RHB Now' => ['code' => 'RHB', 'bg' => '#0284c7', 'fg' => '#fff', 'tag' => 'RHB Bank Berhad'],
        'Hong Leong Connect' => ['code' => 'HLB', 'bg' => '#1e3a8a', 'fg' => '#fff', 'tag' => 'Hong Leong Bank'],
        'Bank Islam' => ['code' => 'BIMB', 'bg' => '#881337', 'fg' => '#fff', 'tag' => 'Bank Islam Malaysia'],
        'AmOnline' => ['code' => 'AM', 'bg' => '#be123c', 'fg' => '#fff', 'tag' => 'AmBank Berhad'],
    ];
@endphp

<div class="payment-workspace">
    <nav class="payment-steps" aria-label="Payment progress">
        <span class="current">1 · Select bank</span>
        <span>2 · Bank Login &amp; TAC</span>
        <span>3 · Receipt</span>
    </nav>

    <div class="fpx-gateway-banner">
        <div class="fpx-banner-left">
            <span class="fpx-mark">FPX</span>
            <div>
                <strong>PayNet FPX Online Banking (B2C)</strong>
                <small>Merchant: Blossom Clinic Healthcare · Ref FPX-BC-{{ str_pad((string) $appointment->id, 5, '0', STR_PAD_LEFT) }}</small>
            </div>
        </div>
        <div class="fpx-banner-right">
            <span class="status-pill success"><i data-lucide="lock" aria-hidden="true"></i> 256-Bit TLS · Simulated FYP Demo</span>
        </div>
    </div>

    <section class="panel panel-slim" style="margin-top:10px;">
        <div class="detail-grid detail-grid-slim">
            <div class="detail-item">
                <span>Patient &amp; Visit</span>
                <strong>{{ $appointment->patient->patient_name ?? '-' }} ({{ $appointment->serviceTypeLabel() }})</strong>
            </div>
            <div class="detail-item">
                <span>Date &amp; Slot</span>
                <strong>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</strong>
            </div>
            <div class="detail-item">
                <span>Attending Doctor</span>
                <strong>{{ $appointment->doctor?->doctor_name ?? 'Assigned Doctor' }}</strong>
            </div>
            <div class="detail-item is-amount-due">
                <span>Total Payable</span>
                <strong style="color:#be1460;font-size:1.05rem;">RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>
        </div>
    </section>

    <section class="panel panel-slim" style="margin-top:10px;">
        <div class="panel-title">
            <div>
                <h2>Select Your Participating Malaysian Bank</h2>
                <span class="muted">Tap any bank below to launch its online banking login &amp; 6-digit TAC screen.</span>
            </div>
            <span class="status-pill pill-compact warning">Test transaction · no real charge.</span>
        </div>

        <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.confirm', $payment) }}">
            @csrf

            <div class="fpx-bank-grid" role="group" aria-label="Participating FPX banks">
                @foreach ($banks as $bank)
                    @php($meta = $bankMeta[$bank] ?? ['code' => 'FPX', 'bg' => '#9d174d', 'fg' => '#fff', 'tag' => 'Online Banking'])
                    <button type="button" class="fpx-bank-tile" data-bank-tile="{{ $bank }}">
                        <span class="fpx-bank-monogram" style="background:{{ $meta['bg'] }};color:{{ $meta['fg'] }};">{{ $meta['code'] }}</span>
                        <span class="fpx-bank-copy">
                            <strong>{{ $bank }}</strong>
                            <small>{{ $meta['tag'] }}</small>
                        </span>
                        <span class="fpx-bank-online"><span class="fpx-online-dot"></span> Online</span>
                    </button>
                @endforeach
            </div>

            <div class="form-grid" style="margin-top:12px;">
                <div class="field">
                    <label for="payment-bank">Selected Bank</label>
                    <select id="payment-bank" name="bank" required>
                        <option value="">-- Choose your bank --</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank }}">{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="action-bar" style="margin-top: 14px;">
                <button class="btn btn-primary" type="submit" id="fpx-proceed-btn">
                    <i data-lucide="shield-check" aria-hidden="true"></i> Proceed to Online Banking · RM {{ number_format($payment->payment_amount, 2) }}
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('patient.payment.checkout.cancel', $payment) }}" style="margin-top: 12px;">
            @csrf
            <button class="btn btn-secondary" type="submit"><i data-lucide="x" aria-hidden="true"></i> Cancel Payment</button>
        </form>
    </section>
</div>

<script>
    (() => {
        const selectEl = document.getElementById('payment-bank');
        const tiles = Array.from(document.querySelectorAll('[data-bank-tile]'));
        const syncTiles = () => {
            const val = selectEl?.value || '';
            tiles.forEach((tile) => tile.classList.toggle('is-selected', tile.dataset.bankTile === val && val !== ''));
        };
        tiles.forEach((tile) => {
            tile.addEventListener('click', () => {
                if (!selectEl) return;
                selectEl.value = tile.dataset.bankTile;
                syncTiles();
            });
        });
        selectEl?.addEventListener('change', syncTiles);
        syncTiles();
    })();
</script>
@endsection
