@extends('layouts.app')

@section('title', 'Confirm FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / FPX Gateway')
@section('page_title', 'Online Banking Authorization')

@section('content')
@php
    $bankStyle = match ($bank) {
        'Maybank2u' => ['gradient' => 'linear-gradient(135deg,#262112 0%,#44350d 100%)', 'accent' => '#fbbf24', 'code' => 'M2U', 'domain' => 'maybank2u.com.my'],
        'CIMB Clicks' => ['gradient' => 'linear-gradient(135deg,#520d13 0%,#8f1620 100%)', 'accent' => '#fca5a5', 'code' => 'CIMB', 'domain' => 'cimbclicks.com.my'],
        'Public Bank' => ['gradient' => 'linear-gradient(135deg,#5d0f12 0%,#991b1b 100%)', 'accent' => '#fecaca', 'code' => 'PBe', 'domain' => 'pbebank.com'],
        'RHB Now' => ['gradient' => 'linear-gradient(135deg,#093352 0%,#0369a1 100%)', 'accent' => '#7dd3fc', 'code' => 'RHB', 'domain' => 'onlinebanking.rhbgroup.com'],
        'Hong Leong Connect' => ['gradient' => 'linear-gradient(135deg,#12204f 0%,#1e40af 100%)', 'accent' => '#93c5fd', 'code' => 'HLB', 'domain' => 'hongleongconnect.my'],
        'Bank Islam' => ['gradient' => 'linear-gradient(135deg,#4c0920 0%,#881337 100%)', 'accent' => '#fda4af', 'code' => 'BIMB', 'domain' => 'bankislam.biz'],
        default => ['gradient' => 'linear-gradient(135deg,#4a132c 0%,#9d174d 100%)', 'accent' => '#f9a8d4', 'code' => 'FPX', 'domain' => 'onlinebanking.fpx.my'],
    };
@endphp

<div class="payment-workspace">
    <nav class="payment-steps" aria-label="Payment progress">
        <span>1 · Select bank</span>
        <span class="current">2 · Login &amp; TAC Code</span>
        <span>3 · Receipt</span>
    </nav>

    <div class="bank-browser-shell">
        <div class="bank-browser-bar" aria-label="Simulated bank security address bar">
            <span class="bank-browser-dots" aria-hidden="true"><i></i><i></i><i></i></span>
            <span class="bank-browser-url"><i data-lucide="lock" aria-hidden="true"></i> https://www.{{ $bankStyle['domain'] }}/fpx/b2c/login</span>
            <span class="bank-browser-tag">FPX Demo Session</span>
        </div>

        <div class="fpx-bank-portal-head is-inside-shell" style="background:{{ $bankStyle['gradient'] }};">
            <div class="fpx-banner-left">
                <span class="fpx-mark" style="background:rgba(255,255,255,.16);color:#fff;border:1px solid rgba(255,255,255,.28);">{{ $bankStyle['code'] }}</span>
                <div>
                    <strong style="color:#fff;font-size:1rem;">{{ $bank }} · Retail Internet Banking</strong>
                    <small style="color:#f5dce8;">Security Phrase: <strong style="color:{{ $bankStyle['accent'] }};">✿ Blossom Verified</strong> · Merchant: Blossom Clinic Healthcare · Ref FPX-BC-{{ str_pad((string) $appointment->id, 5, '0', STR_PAD_LEFT) }}</small>
                </div>
            </div>
            <div class="fpx-bank-portal-amount">
                <span>Payable Amount</span>
                <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>
        </div>

        <div class="bank-portal-body bento-2" style="align-items:start;">
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Step 1 · Bank Sign-In</span>
                        <h2>{{ $bank }} Login Credentials</h2>
                    </div>
                    <span class="status-pill pill-compact success"><i data-lucide="shield-check" aria-hidden="true"></i> Encrypted</span>
                </div>

                <form class="form-stack" method="POST" action="{{ route('patient.payment.checkout.sendOtp', $payment) }}">
                    @csrf
                    <input type="hidden" name="bank" value="{{ $bank }}">

                    <div class="field">
                        <label for="fpx-username">{{ $bank }} Username / User ID</label>
                        <input id="fpx-username" name="fpx_username" type="text" autocomplete="off" value="{{ old('fpx_username', session('payment_username_' . $payment->id, '')) }}" placeholder="Enter online banking username" required>
                    </div>

                    <div class="field">
                        <label for="fpx-pin">{{ $bank }} Password / PIN</label>
                        <div class="fpx-pin-wrap">
                            <input id="fpx-pin" name="fpx_pin" type="password" autocomplete="new-password" placeholder="Enter online banking password" required>
                            <button type="button" class="btn btn-secondary btn-small" id="toggle-fpx-pin" aria-label="Show password"><i data-lucide="eye" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <div class="action-bar">
                        <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="smartphone" aria-hidden="true"></i> {{ session('payment_otp_demo') ? 'Resend 6-Digit TAC Code' : 'Sign In & Request 6-Digit TAC' }}</button>
                    </div>
                </form>
            </section>

            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Step 2 · TAC Authorization</span>
                        <h2>Authorize FPX Transfer</h2>
                    </div>
                    @if (session('payment_otp_demo'))
                        <span class="status-pill pill-compact warning" data-tac-countdown="{{ (int) session('payment_otp_expires_' . $payment->id, time() + 300) }}">Valid 05:00</span>
                    @endif
                </div>

                @if(session('payment_otp_demo'))
                    <div class="fpx-sms-toast" role="status">
                        <div class="fpx-sms-head">
                            <strong><i data-lucide="message-square-lock" aria-hidden="true"></i> SMS / Secure2u TAC Alert</strong>
                            <button type="button" class="btn btn-secondary btn-small" id="autofill-tac-btn" data-tac-code="{{ session('payment_otp_demo') }}">Auto-Fill TAC</button>
                        </div>
                        <p style="margin:4px 0;">[{{ $bank }} TAC] Pay <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong> to Blossom Clinic (ID: {{ session('payment_username_' . $payment->id) ?: 'Authorized User' }}).</p>
                        <div class="fpx-tac-display">Verification code: <strong>{{ session('payment_otp_demo') }}</strong></div>
                    </div>
                @else
                    <div class="alert-toast info" style="margin-bottom:10px;padding:8px 12px;">
                        <i data-lucide="info"></i>
                        <p style="margin:0;font-size:.82rem;">Enter your demo {{ $bank }} username and password on the left to receive your 6-digit TAC code.</p>
                    </div>
                @endif

                <form class="form-stack" id="fpx-complete-form" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}">
                    @csrf
                    <input type="hidden" name="bank" value="{{ $bank }}">
                    <input type="hidden" name="fpx_username" value="{{ old('fpx_username', session('payment_username_' . $payment->id)) }}">

                    <div class="field">
                        <label for="payment-code">6-Digit Verification / TAC Code</label>
                        <input id="payment-code" class="fpx-tac-input" type="text" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" name="otp" maxlength="6" placeholder="• • • • • •" required>
                    </div>

                    <div class="action-bar">
                        <button class="btn btn-primary btn-small" type="submit" id="fpx-authorize-btn"><i data-lucide="check-circle-2" aria-hidden="true"></i> Authorize &amp; Pay RM {{ number_format($payment->payment_amount, 2) }}</button>
                        <a class="btn btn-secondary btn-small" href="{{ route('patient.payment.checkout', $payment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Change Bank</a>
                        <a class="btn btn-secondary btn-small" href="{{ route('patient.payments.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>

<script>
    (() => {
        const pinInput = document.getElementById('fpx-pin');
        const togglePin = document.getElementById('toggle-fpx-pin');
        togglePin?.addEventListener('click', () => {
            if (!pinInput) return;
            pinInput.type = pinInput.type === 'password' ? 'text' : 'password';
        });

        const fillBtn = document.getElementById('autofill-tac-btn');
        const otpInput = document.getElementById('payment-code');
        fillBtn?.addEventListener('click', () => {
            if (!otpInput) return;
            otpInput.value = fillBtn.dataset.tacCode || '';
            otpInput.focus();
        });

        const form = document.getElementById('fpx-complete-form');
        const authBtn = document.getElementById('fpx-authorize-btn');
        form?.addEventListener('submit', () => {
            if (authBtn) {
                authBtn.disabled = true;
                authBtn.textContent = 'Authorizing via FPX...';
            }
        });

        const timerEl = document.querySelector('[data-tac-countdown]');
        if (timerEl) {
            const expiresAt = Number(timerEl.dataset.tacCountdown || 0) * 1000;
            const updateTimer = () => {
                const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
                const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                const secs = String(diff % 60).padStart(2, '0');
                timerEl.textContent = diff > 0 ? `Valid ${mins}:${secs}` : 'Expired · Resend TAC';
            };
            updateTimer();
            window.setInterval(updateTimer, 1000);
        }
    })();
</script>
@endsection
