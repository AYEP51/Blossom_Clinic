@if ($appointment->payment?->payment_status === 'paid' && $appointment->queue && in_array($appointment->qrCode?->status, ['active', 'checked_in'], true))
    <section class="panel booking-pass">
        <div class="booking-pass-copy">
            <span class="eyebrow">Your clinic check-in pass</span>
            <h2>Show this QR at Blossom Clinic</h2>
            <p class="muted">Your unique booking QR is saved to this account. The clinic camera will scan it and assign your queue number when you arrive.</p>
            <div class="booking-pass-details">
                <span><strong>Appointment</strong> {{ $appointment->appointment_date->format('M d, Y') }} · {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</span>
                <span><strong>Queue number</strong> {{ $appointment->queue->queue_number ?? 'Assigned at check-in' }}</span>
                <span><strong>QR reference</strong> #{{ $appointment->qrCode->id }}</span>
            </div>
            <div class="booking-pass-actions">
                <button class="btn btn-primary" type="button" data-qr-open aria-haspopup="dialog"><i data-lucide="scan-qr-code"></i> Show clinic QR</button>
                <button class="btn btn-secondary" type="button" onclick="window.print()"><i data-lucide="printer"></i> Print or save</button>
            </div>
        </div>
        <button class="booking-pass-code" type="button" data-qr-open aria-haspopup="dialog" aria-label="Tap to show your clinic booking QR code">
            {!! \App\Support\QrCodeImage::render($appointment->qrCode->qr_code, 240) !!}
            <span>Tap to show clinic QR</span>
        </button>
    </section>

    <dialog class="qr-fullscreen" data-qr-dialog aria-label="Clinic booking QR code">
        <button class="qr-fullscreen-close" type="button" data-qr-close aria-label="Close QR code"><i data-lucide="x"></i></button>
        {!! \App\Support\QrCodeImage::render($appointment->qrCode->qr_code, 480) !!}
    </dialog>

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
            })();
        </script>
    @endonce
@endif
