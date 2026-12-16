@php
    $pendingQrVisit = $pendingVisit ?? null;
    $missedQrVisit = $missedVisit ?? null;
@endphp

@if ($pendingQrVisit?->appointment_status === 'awaiting_qr_scan')
    @php
        $windowStart = $pendingQrVisit->checkInWindowStart();
        $deadline = $pendingQrVisit->checkInDeadline();
        $nowAtView = now();
        $isBeforeWindow = $windowStart && $nowAtView->lt($windowStart);
        $isExpiredWindow = $nowAtView->gte($deadline);
        $targetMoment = $isBeforeWindow ? $windowStart : $deadline;
        $diffMinutes = max(0, (int) $nowAtView->diffInMinutes($targetMoment, false));
        $diffHours = intdiv($diffMinutes, 60);
        $remMinutes = $diffMinutes % 60;
        $countdownLabel = $isExpiredWindow
            ? 'QR expired — please book another time slot to get a new QR'
            : ($isBeforeWindow
                ? 'Valid window opens in ' . ($diffHours ? "{$diffHours} hr " : '') . "{$remMinutes} min"
                : 'Scan within ' . ($diffHours ? "{$diffHours} hr " : '') . "{$remMinutes} min (before {$deadline->format('h:i A')})");
    @endphp
    <section class="panel check-in-reminder" role="status" style="border-color:#f59e0b;background:#fffbeb;">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
            <span class="status-pill warning"><i data-lucide="clock-alert" aria-hidden="true"></i> Check-in deadline · {{ $pendingQrVisit->slotWindowLabel() }}</span>
            <strong data-qr-countdown data-server-now="{{ $nowAtView->toIso8601String() }}" data-window-start="{{ $windowStart?->toIso8601String() ?? '' }}" data-window-end="{{ $deadline->toIso8601String() }}" data-slot-label="{{ $pendingQrVisit->slotWindowLabel() }}" style="color:#92400e;">{{ $countdownLabel }}</strong>
        </div>
        <h2 style="margin-top:8px;">Arrive and scan before {{ $deadline->format('h:i A') }}</h2>
        <p class="muted" style="margin-bottom:0;">
            @if ($windowStart)
                Your booking QR is valid strictly during <strong>{{ $windowStart->format('h:i A') }} – {{ $deadline->format('h:i A') }}</strong>. If you miss scanning within this window, the old QR becomes invalid and you must book a new time slot for a fresh QR.
            @else
                Your booking QR must be scanned at the clinic before {{ $deadline->format('h:i A') }}. Missing check-in cancels this booking automatically so you can choose another open slot.
            @endif
        </p>
    </section>
@endif

@if ($missedQrVisit)
    <section class="panel check-in-reminder" role="status" style="border-color:#e11d74;background:#fff1f5;">
        <span class="status-pill warning"><i data-lucide="qr-code" aria-hidden="true"></i> Cancelled · missed check-in</span>
        <h2 style="margin-top:8px;">Your earlier QR scan window ({{ $missedQrVisit->slotWindowLabel() }}) has expired</h2>
        <p class="muted">The booking QR was not scanned before {{ $missedQrVisit->checkInDeadline()->format('h:i A') }}. That QR code is no longer valid — please book another open slot to receive a brand-new QR code.</p>
        <a class="btn btn-primary" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus" aria-hidden="true"></i> Book Another Slot &amp; Get New QR</a>
    </section>
@endif

@once
    <script>
        (() => {
            const formatDuration = (ms) => {
                const totalMins = Math.max(0, Math.ceil(ms / 60000));
                const hrs = Math.floor(totalMins / 60);
                const mins = totalMins % 60;
                return (hrs ? `${hrs} hr ` : '') + `${mins} min`;
            };
            const updateTimers = () => {
                document.querySelectorAll('[data-qr-countdown]').forEach((node) => {
                    const serverStart = new Date(node.dataset.serverNow).getTime();
                    if (!node.dataset.loadedAt) node.dataset.loadedAt = String(Date.now());
                    const nowMs = serverStart + (Date.now() - Number(node.dataset.loadedAt));
                    const startMs = node.dataset.windowStart ? new Date(node.dataset.windowStart).getTime() : null;
                    const endMs = new Date(node.dataset.windowEnd).getTime();
                    if (nowMs >= endMs) {
                        node.textContent = 'QR window expired — please book another time slot to get a new QR';
                    } else if (startMs && nowMs < startMs) {
                        node.textContent = `Valid window opens in ${formatDuration(startMs - nowMs)}`;
                    } else {
                        node.textContent = `Scan within ${formatDuration(endMs - nowMs)} remaining`;
                    }
                });
            };
            if (document.querySelector('[data-qr-countdown]')) {
                updateTimers();
                window.setInterval(updateTimers, 15000);
            }
        })();
    </script>
@endonce
