@if ($appointment->appointment_status !== 'completed' && $appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
    <section class="panel booking-pass {{ $appointment->qrCode->status === 'checked_in' ? 'booking-pass-checked-in' : '' }}" data-queue-live-url="{{ route('patient.queue.live', $appointment) }}" data-qr-status="{{ $appointment->qrCode->status }}">
        <div class="booking-pass-copy">
            @if ($appointment->queue->queue_number)
                <span class="eyebrow">Your queue number</span>
                <strong class="arrival-number" data-your-queue>{{ $appointment->queue->queue_number }}</strong>
            @else
                <span class="eyebrow">Your clinic check-in pass</span>
            @endif
            <h2>{{ $appointment->qrCode->status === 'active' ? 'Show this QR at Blossom Clinic' : 'Checked in · queue ready' }}</h2>
            <p class="muted">{{ $appointment->qrCode->status === 'active' ? 'Scan at clinic reception during your booked 2-hour slot window.' : 'Check-in confirmed. Follow your live visit stage below.' }}</p>
            <div class="booking-pass-details">
                <div class="booking-pass-row"><strong>Slot Window</strong><span>{{ $appointment->appointment_date->format('d M Y') }} · {{ $appointment->slotWindowLabel() }}</span></div>
                <div class="booking-pass-row booking-pass-queue-detail"><strong>Queue Number</strong><span data-queue-number>{{ $appointment->queue->queue_number ?? 'Assigned at check-in' }}</span></div>
                @if ($appointment->qrCode->status === 'active')
                <div class="booking-pass-row"><strong>QR Reference</strong><span>#{{ $appointment->qrCode->id }}</span></div>
                @endif
            </div>
            @if ($appointment->qrCode->status === 'active')
            <div class="booking-pass-actions">
                <button class="btn btn-primary" type="button" data-qr-open aria-haspopup="dialog"><i data-lucide="scan-qr-code"></i> Show clinic QR</button>
                <button class="btn btn-secondary btn-icon-only" type="button" onclick="window.print()" title="Print or save" aria-label="Print or save"><i data-lucide="printer" aria-hidden="true"></i></button>
            </div>
            @endif
        </div>
        @if ($appointment->qrCode->status === 'active')
        <button class="booking-pass-code" type="button" data-qr-open aria-haspopup="dialog" aria-label="Tap to show your clinic booking QR code">
            {!! \App\Support\QrCodeImage::render($appointment->qrCode->qr_code, 340) !!}
            <span>Tap to show clinic QR</span>
        </button>
        @endif
    </section>

    @if ($appointment->qrCode->status === 'active')
    <dialog class="qr-fullscreen" data-qr-dialog aria-label="Clinic booking QR code">
        <button class="qr-fullscreen-close" type="button" data-qr-close aria-label="Close QR code"><i data-lucide="x"></i></button>
        {!! \App\Support\QrCodeImage::render($appointment->qrCode->qr_code, 640) !!}
    </dialog>
    @endif

    @once
        <script>
            (() => {
                const setupQrPass = () => {
                    const dialog = document.querySelector('[data-qr-dialog]');
                    if (!dialog || dialog.dataset.ready === 'true') return;
                    dialog.dataset.ready = 'true';

                    document.querySelectorAll('[data-qr-open]').forEach((trigger) => {
                        trigger.addEventListener('click', () => {
                            if (typeof dialog.showModal === 'function') dialog.showModal();
                        });
                    });
                    dialog.querySelector('[data-qr-close]')?.addEventListener('click', () => dialog.close());
                    dialog.addEventListener('click', (event) => {
                        if (event.target === dialog) dialog.close();
                    });
                };

                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', setupQrPass, { once: true });
                } else {
                    setupQrPass();
                }
                const pollQueuePass = async () => {
                    const pass = document.querySelector('[data-queue-live-url]');
                    if (!pass || document.hidden || window.blossomQueueRequestPending) return;
                    window.blossomQueueRequestPending = true;
                    try {
                        const response = await fetch(pass.dataset.queueLiveUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                        if (!response.ok) return;
                        const data = await response.json();
                        if (data.missed_check_in || (pass.dataset.qrStatus === 'active' && data.queue_number)) {
                            window.location.reload();
                            return;
                        }
                        if (data.queue_number) pass.querySelector('[data-queue-number]').textContent = data.queue_number;
                        document.querySelectorAll('[data-your-queue]').forEach((node) => { node.textContent = data.queue_number ?? '—'; });
                        document.querySelectorAll('[data-checked-in-today]').forEach((node) => { node.textContent = data.checked_in_today ?? 0; });
                        document.querySelectorAll('[data-waiting-ahead]').forEach((node) => { node.textContent = data.waiting_ahead ?? '—'; });
                        document.querySelectorAll('[data-patients-ahead]').forEach((node) => { node.textContent = data.patients_ahead ?? '—'; });
                        document.querySelectorAll('[data-now-consulting]').forEach((node) => { node.textContent = data.now_serving ?? '—'; });
                        const serving = document.querySelector('[data-now-serving]');
                        if (serving) serving.textContent = data.now_serving ?? '—';
                        const room = document.querySelector('[data-queue-room]');
                        if (room && data.room) room.textContent = data.room;
                    } catch (_) { /* Keep the last confirmed queue number while offline. */ }
                    finally { window.blossomQueueRequestPending = false; }
                };
                window.setInterval(pollQueuePass, 12000);
            })();
        </script>
    @endonce
@endif
