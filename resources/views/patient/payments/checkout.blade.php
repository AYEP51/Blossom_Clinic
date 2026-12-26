@extends('layouts.app')

@section('title', 'FPX Online Banking - Blossom Clinic')
@section('eyebrow', 'Patient / FPX Gateway')
@section('page_title', 'Secure FPX Online Banking')

@section('content')
@php
    $bankMeta = [
        'Maybank2u' => ['code' => 'M2U', 'bg' => '#fbbf24', 'fg' => '#1f1606', 'tag' => 'Maybank Berhad'],
        'CIMB Clicks' => ['code' => 'CIMB', 'bg' => '#dc2626', 'fg' => '#fff', 'tag' => 'CIMB Bank'],
        'Public Bank' => ['code' => 'PBe', 'bg' => '#b91c1c', 'fg' => '#fff', 'tag' => 'Public Bank'],
        'RHB Now' => ['code' => 'RHB', 'bg' => '#0284c7', 'fg' => '#fff', 'tag' => 'RHB Bank'],
        'Hong Leong Connect' => ['code' => 'HLB', 'bg' => '#1e3a8a', 'fg' => '#fff', 'tag' => 'Hong Leong'],
        'Bank Islam' => ['code' => 'BIMB', 'bg' => '#881337', 'fg' => '#fff', 'tag' => 'Bank Islam'],
        'AmOnline' => ['code' => 'AM', 'bg' => '#be123c', 'fg' => '#fff', 'tag' => 'AmBank'],
    ];
@endphp

<div class="payment-workspace">
    <nav class="payment-steps" aria-label="Payment progress">
        <span class="current">1 · Select Bank</span>
        <span>2 · Login &amp; TAC</span>
        <span>3 · Receipt</span>
    </nav>

    <section class="fpx-unified-card">
        <div class="fpx-unified-head">
            <div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:2px;">
                    <span class="fpx-queue-pill" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff;">FPX</span>
                    <span class="fpx-queue-pill" style="background:rgba(255,255,255,.16);border-color:rgba(255,255,255,.3);color:#fff;">{{ $appointment->queue?->queue_number ?? 'Pending' }}</span>
                </div>
                <strong>Select Your Malaysian Bank</strong>
                <small>PayNet FPX Online Banking (B2C) · Ref FPX-BC-{{ str_pad((string) $appointment->id, 5, '0', STR_PAD_LEFT) }}</small>
            </div>
            <div class="fpx-unified-amount">
                <span>Total Payable</span>
                <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>
        </div>

        <div class="fpx-unified-body">
            <div class="fpx-summary-strip">
                <div class="fpx-summary-chip">
                    <span>Patient</span>
                    <strong>{{ $appointment->patient->patient_name ?? '-' }}</strong>
                </div>
                <div class="fpx-summary-chip">
                    <span>Visit</span>
                    <strong>{{ $appointment->serviceTypeLabel() }}</strong>
                </div>
                <div class="fpx-summary-chip">
                    <span>Date &amp; Slot</span>
                    <strong>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</strong>
                </div>
                <div class="fpx-summary-chip">
                    <span>Doctor</span>
                    <strong>{{ $appointment->doctor?->doctor_name ?? 'Assigned' }}</strong>
                </div>
            </div>

            <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.confirm', $payment) }}" style="gap:8px;">
                @csrf
                <div class="fpx-bank-grid" role="group" aria-label="Participating FPX banks">
                    @foreach ($banks as $bank)
                        @php($meta = $bankMeta[$bank] ?? ['code' => 'FPX', 'bg' => '#9d174d', 'fg' => '#fff', 'tag' => 'Online'])
                        <button type="button" class="fpx-bank-tile" data-bank-tile="{{ $bank }}">
                            <span class="fpx-bank-monogram" style="background:{{ $meta['bg'] }};color:{{ $meta['fg'] }};">{{ $meta['code'] }}</span>
                            <span class="fpx-bank-copy">
                                <strong>{{ $bank }}</strong>
                                <small>{{ $meta['tag'] }}</small>
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="field" style="max-width:260px;">
                    <label for="payment-bank" style="font-size:.66rem;">Selected Bank</label>
                    <select id="payment-bank" class="fpx-bank-select" name="bank" required>
                        <option value="">-- Choose your bank --</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank }}">{{ $bank }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="fpx-slim-actions" style="justify-content:space-between;">
                    <button class="btn btn-primary" type="submit" id="fpx-proceed-btn">
                        <i data-lucide="shield-check" aria-hidden="true"></i> Proceed · RM {{ number_format($payment->payment_amount, 2) }}
                    </button>
                </div>
            </form>

            <form method="POST" action="{{ route('patient.payment.checkout.cancel', $payment) }}" class="fpx-slim-actions" style="margin-top:-2px;">
                @csrf
                <button class="btn btn-secondary" type="submit"><i data-lucide="x" aria-hidden="true"></i> Cancel</button>
            </form>
        </div>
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
                const targetBank = tile.dataset.bankTile || '';
                selectEl.value = targetBank;
                Array.from(selectEl.options).forEach((opt) => {
                    opt.selected = opt.value === targetBank;
                });
                selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                syncTiles();
            });
        });
        selectEl?.addEventListener('change', syncTiles);
        syncTiles();
    })();
</script>
@endsection
