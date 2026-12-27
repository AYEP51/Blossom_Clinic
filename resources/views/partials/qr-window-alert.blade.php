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
    <section class="slim-alert-ribbon is-amber is-structured" role="status">
        <div class="slim-alert-top">
            <div class="slim-alert-lead">
                <span class="slim-alert-icon"><i data-lucide="clock-alert" aria-hidden="true"></i></span>
                <span class="status-pill pill-compact warning">QR Check-In Window</span>
            </div>
            <strong class="status-pill pill-compact warning" data-qr-countdown data-server-now="{{ $nowAtView->toIso8601String() }}" data-window-start="{{ $windowStart?->toIso8601String() ?? '' }}" data-window-end="{{ $deadline->toIso8601String() }}" data-slot-label="{{ $pendingQrVisit->slotWindowLabel() }}">{{ $countdownLabel }}</strong>
        </div>
        <div class="slim-alert-list">
            <div class="slim-alert-row">
                <strong>Arrive &amp; scan before {{ $deadline->format('h:i A') }}</strong>
                <span class="muted">Valid on {{ $pendingQrVisit->appointment_date->format('d M Y') }} · {{ $pendingQrVisit->slotWindowLabel() }}</span>
            </div>
        </div>
    </section>
@endif

@if ($missedQrVisit)
    <section class="slim-alert-ribbon is-rose is-structured" role="status">
        <div class="slim-alert-top">
            <div class="slim-alert-lead">
                <span class="slim-alert-icon"><i data-lucide="qr-code" aria-hidden="true"></i></span>
                <span class="status-pill pill-compact warning">Cancelled · missed check-in</span>
            </div>
            <a class="btn btn-primary btn-small" href="{{ route('patient.appointments.create') }}"><i data-lucide="calendar-plus" aria-hidden="true"></i> Book Another Slot</a>
        </div>
        <div class="slim-alert-list">
            <div class="slim-alert-row">
                <strong>Earlier QR window ({{ $missedQrVisit->slotWindowLabel() }}) expired</strong>
                <span class="muted">Deadline {{ $missedQrVisit->checkInDeadline()->format('h:i A') }}</span>
            </div>
        </div>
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
