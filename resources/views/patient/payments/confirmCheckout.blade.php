@extends('layouts.app')

@section('title', 'Confirm FPX Payment - Blossom Clinic')
@section('eyebrow', 'Patient / FPX Gateway')
@section('page_title', 'Online Banking Authorization')

@section('content')
@php
    $bankStyle = match ($bank) {
        'Maybank2u' => ['gradient' => 'linear-gradient(135deg,#262112 0%,#523f0d 100%)', 'accent' => '#fbbf24', 'code' => 'M2U', 'domain' => 'maybank2u.com.my'],
        'CIMB Clicks' => ['gradient' => 'linear-gradient(135deg,#520d13 0%,#8f1620 100%)', 'accent' => '#fca5a5', 'code' => 'CIMB', 'domain' => 'cimbclicks.com.my'],
        'Public Bank' => ['gradient' => 'linear-gradient(135deg,#5d0f12 0%,#991b1b 100%)', 'accent' => '#fecaca', 'code' => 'PBe', 'domain' => 'pbebank.com'],
        'RHB Now' => ['gradient' => 'linear-gradient(135deg,#093352 0%,#0369a1 100%)', 'accent' => '#7dd3fc', 'code' => 'RHB', 'domain' => 'onlinebanking.rhbgroup.com'],
        'Hong Leong Connect' => ['gradient' => 'linear-gradient(135deg,#12204f 0%,#1e40af 100%)', 'accent' => '#93c5fd', 'code' => 'HLB', 'domain' => 'hongleongconnect.my'],
        'Bank Islam' => ['gradient' => 'linear-gradient(135deg,#4c0920 0%,#881337 100%)', 'accent' => '#fda4af', 'code' => 'BIMB', 'domain' => 'bankislam.biz'],
        default => ['gradient' => 'linear-gradient(135deg,#4a132c 0%,#9d174d 100%)', 'accent' => '#f9a8d4', 'code' => 'FPX', 'domain' => 'onlinebanking.fpx.my'],
    };
    $existingOtp = session('payment_otp_demo');
    $existingExpires = (int) session('payment_otp_expires_' . $payment->id, 0);
    $existingUsername = old('fpx_username', session('payment_username_' . $payment->id, ''));
@endphp

<div class="payment-workspace">
    <nav class="payment-steps" aria-label="Payment progress">
        <span class="done">1 · Bank</span>
        <span class="current">2 · Login &amp; TAC</span>
        <span>3 · Receipt</span>
    </nav>

    <section class="fpx-unified-card" style="--bank-accent:{{ $bankStyle['accent'] }};">
        <div class="fpx-unified-head" style="background:{{ $bankStyle['gradient'] }};">
            <div style="display:flex;align-items:center;gap:9px;min-width:0;">
                <span class="fpx-mark" style="background:rgba(255,255,255,.16);color:#fff;border:1px solid rgba(255,255,255,.28);width:36px;height:36px;flex:0 0 36px;display:inline-flex;align-items:center;justify-content:center;border-radius:9px;font-weight:900;font-size:.7rem;">{{ $bankStyle['code'] }}</span>
                <div style="min-width:0;">
                    <strong style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $bank }} · Retail Internet Banking</strong>
                    <small>{{ $bankStyle['domain'] }} · <strong style="color:{{ $bankStyle['accent'] }};">✿ Blossom Verified</strong></small>
                </div>
            </div>
            <div class="fpx-unified-amount">
                <span>Payable</span>
                <strong>RM {{ number_format($payment->payment_amount, 2) }}</strong>
            </div>
        </div>

        <div class="fpx-unified-body">
            <div class="fpx-auth-grid">
                <form class="fpx-auth-col" id="fpx-send-otp-form" method="POST" action="{{ route('patient.payment.checkout.sendOtp', $payment) }}">
                    @csrf
                    <input type="hidden" name="bank" value="{{ $bank }}">
                    <div class="fpx-auth-col-head">
                        <strong>1 · {{ $bank }} Sign-In</strong>
                        <span class="status-pill pill-compact success" data-lock-tone="success"><i data-lucide="lock" aria-hidden="true" style="width:11px;height:11px;"></i> TLS</span>
                    </div>

                    <div class="field">
                        <label for="fpx-username">Username / User ID</label>
                        <input id="fpx-username" name="fpx_username" type="text" autocomplete="off" value="{{ $existingUsername }}" placeholder="Enter {{ $bank }} username" required>
                    </div>

                    <div class="field">
                        <label for="fpx-pin">Password / PIN</label>
                        <input id="fpx-pin" name="fpx_pin" type="password" autocomplete="new-password" placeholder="Enter password" required>
                    </div>

                    <div class="fpx-slim-actions">
                        <button class="btn btn-secondary" type="submit" id="fpx-send-otp-btn">
                            <i data-lucide="smartphone" aria-hidden="true"></i>
                            <span id="fpx-send-otp-label">{{ $existingOtp ? 'Resend 6-Digit TAC' : 'Request 6-Digit TAC' }}</span>
                        </button>
                    </div>
                </form>

                <div class="fpx-auth-col">
                    <div class="fpx-auth-col-head">
                        <strong>2 · TAC Authorization</strong>
                        <span class="status-pill pill-compact warning" id="fpx-tac-timer" data-tac-countdown="{{ $existingExpires }}" @if(!$existingOtp) hidden @endif>Valid 05:00</span>
                    </div>

                    <div id="fpx-tac-alert" class="fpx-sms-toast" role="status" @if(!$existingOtp) hidden @endif>
                        <div class="fpx-sms-head">
                            <strong><i data-lucide="message-square-lock" aria-hidden="true"></i> {{ $bank }} TAC Alert</strong>
                            <button type="button" class="btn btn-secondary btn-small" id="autofill-tac-btn" data-tac-code="{{ $existingOtp ?? '' }}" style="height:24px;min-height:24px;padding:0 8px;font-size:.66rem;border-radius:999px;">Auto-Fill</button>
                        </div>
                        <div class="fpx-tac-display">Code: <strong id="fpx-tac-code-text">{{ $existingOtp ?? '------' }}</strong> · <span id="fpx-tac-user-text">{{ $existingUsername ?: 'Authorized User' }}</span></div>
                    </div>

                    <p id="fpx-tac-hint" class="muted" style="margin:0;font-size:.71rem;line-height:1.3;" @if($existingOtp) hidden @endif>Enter your {{ $bank }} username &amp; password, then tap <strong>Request 6-Digit TAC</strong>.</p>

                    <form id="fpx-complete-form" method="POST" action="{{ route('patient.payment.checkout.complete', $payment) }}" style="display:grid;gap:7px;">
                        @csrf
                        <input type="hidden" name="bank" value="{{ $bank }}">
                        <input type="hidden" name="fpx_username" id="fpx-complete-username" value="{{ $existingUsername }}">

                        <div class="field">
                            <label for="payment-code">6-Digit TAC Code</label>
                            <input id="payment-code" class="fpx-tac-input" type="text" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" name="otp" maxlength="6" placeholder="• • • • • •" required>
                        </div>

                        <div class="fpx-slim-actions">
                            <button class="btn btn-primary" type="submit" id="fpx-authorize-btn"><i data-lucide="check-circle-2" aria-hidden="true"></i> Pay RM {{ number_format($payment->payment_amount, 2) }}</button>
                            <a class="btn btn-secondary" href="{{ route('patient.payment.checkout', $payment) }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Bank</a>
                            <a class="btn btn-secondary" href="{{ route('patient.payments.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    (() => {
        const otpForm = document.getElementById('fpx-send-otp-form');
        const otpBtn = document.getElementById('fpx-send-otp-btn');
        const otpBtnLabel = document.getElementById('fpx-send-otp-label');
        const tacAlert = document.getElementById('fpx-tac-alert');
        const tacHint = document.getElementById('fpx-tac-hint');
        const tacCodeText = document.getElementById('fpx-tac-code-text');
        const tacUserText = document.getElementById('fpx-tac-user-text');
        const fillBtn = document.getElementById('autofill-tac-btn');
        const otpInput = document.getElementById('payment-code');
        const timerEl = document.getElementById('fpx-tac-timer');
        const completeUsername = document.getElementById('fpx-complete-username');
        const usernameInput = document.getElementById('fpx-username');
        let countdownHandle = null;

        const startCountdown = (expiresUnix) => {
            if (!timerEl || !expiresUnix) return;
            timerEl.hidden = false;
            timerEl.dataset.tacCountdown = String(expiresUnix);
            if (countdownHandle) window.clearInterval(countdownHandle);
            const expiresAt = Number(expiresUnix) * 1000;
            const updateTimer = () => {
                const diff = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
                const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                const secs = String(diff % 60).padStart(2, '0');
                timerEl.textContent = diff > 0 ? `Valid ${mins}:${secs}` : 'Expired';
            };
            updateTimer();
            countdownHandle = window.setInterval(updateTimer, 1000);
        };

        if (timerEl && Number(timerEl.dataset.tacCountdown || 0) > 0 && !timerEl.hidden) {
            startCountdown(Number(timerEl.dataset.tacCountdown));
        }

        otpForm?.addEventListener('submit', async (event) => {
            if (!window.fetch) return;
            event.preventDefault();
            if (otpBtn) otpBtn.disabled = true;
            if (otpBtnLabel) otpBtnLabel.textContent = 'Sending TAC…';
            try {
                const formData = new FormData(otpForm);
                const csrf = formData.get('_token') || '';
                const res = await fetch(otpForm.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': String(csrf),
                    },
                    body: formData,
                });
                const data = await res.json();
                if (!res.ok || !data.ok) throw new Error(data.message || 'Unable to generate TAC.');
                if (tacHint) tacHint.hidden = true;
                if (tacAlert) tacAlert.hidden = false;
                if (tacCodeText) tacCodeText.textContent = data.otp;
                if (tacUserText) tacUserText.textContent = data.username || 'Authorized User';
                if (fillBtn) fillBtn.dataset.tacCode = data.otp;
                if (completeUsername && usernameInput) completeUsername.value = usernameInput.value;
                startCountdown(data.expires_at);
                if (otpBtnLabel) otpBtnLabel.textContent = 'Resend 6-Digit TAC';
                otpInput?.focus();
            } catch (_) {
                otpForm.submit();
            } finally {
                if (otpBtn) otpBtn.disabled = false;
            }
        });

        fillBtn?.addEventListener('click', () => {
            if (!otpInput) return;
            otpInput.value = fillBtn.dataset.tacCode || '';
            otpInput.focus();
        });

        const completeForm = document.getElementById('fpx-complete-form');
        const authBtn = document.getElementById('fpx-authorize-btn');
        completeForm?.addEventListener('submit', () => {
            if (completeUsername && usernameInput && usernameInput.value) {
                completeUsername.value = usernameInput.value;
            }
            if (authBtn) {
                authBtn.disabled = true;
                authBtn.textContent = 'Authorizing…';
            }
        });
    })();
</script>
@endsection
