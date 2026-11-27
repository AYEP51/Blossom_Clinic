@php
    $checkpoints = [
        ['title' => 'Booking', 'icon' => 'calendar-check', 'state' => $progress['bookingState'], 'detail' => $progress['bookingDetail'], 'eta' => $progress['bookingEta']],
        ['title' => 'Symptom pre-check', 'icon' => 'clipboard-check', 'state' => $progress['symptomState'], 'detail' => $progress['symptomDetail'], 'eta' => 'Before your visit'],
        ['title' => 'QR check-in & queue', 'icon' => 'scan-line', 'state' => $progress['queueState'], 'detail' => $progress['queueDetail'], 'eta' => $progress['queueEta']],
        ['title' => 'Height & weight', 'icon' => 'ruler', 'state' => $progress['vitalsState'], 'detail' => $progress['vitalsDetail'], 'eta' => $progress['vitalsEta']],
        ['title' => 'Consultation', 'icon' => 'stethoscope', 'state' => $progress['consultationState'], 'detail' => $progress['consultationDetail'], 'eta' => $progress['consultationEta']],
        ['title' => 'Payment', 'icon' => 'credit-card', 'state' => $progress['paymentState'], 'detail' => $progress['paymentDetail'], 'eta' => $progress['paymentEta']],
        ['title' => 'Complete', 'icon' => 'flag-triangle-right', 'state' => $progress['endState'], 'detail' => $progress['endDetail'], 'eta' => $progress['endEta']],
    ];
@endphp


<section class="panel patient-tracker" data-live-tracker data-progress-url="{{ route('patient.queue.progress', $appointment) }}">
<section class="panel vitals-panel"><h3>Height, weight & BMI</h3><div class="detail-grid"><div class="detail-item"><span>Height</span><strong>{{ $appointment->height_cm ? $appointment->height_cm . ' cm' : 'Not recorded' }}</strong></div><div class="detail-item"><span>Weight</span><strong>{{ $appointment->weight_kg ? $appointment->weight_kg . ' kg' : 'Not recorded' }}</strong></div><div class="detail-item"><span>BMI</span><strong>{{ $appointment->bmi ?? 'Not recorded' }}</strong></div>@if($appointment->prototype_demo_height_cm)<div class="detail-item"><span>Prototype demo · not a medical measurement</span><strong>{{ $appointment->prototype_demo_height_cm }} cm (object × 10)</strong></div>@endif</div><p class="muted">Measurements appear after the clinic station records them. Your doctor will interpret them with your medical history.</p></section>
    <div class="journey-heading">
        <div>
            <span class="eyebrow">Your visit, step by step</span>
            <h2>Your care journey</h2>
            <p class="muted">Follow each checkpoint from booking through consultation and payment.</p>
        </div>
        <span class="live-indicator"><span></span> Live updates · every 15 sec</span>
    </div>

    @if ($appointment->queue?->check_in_time?->isToday())
        <div class="queue-daily-summary" role="status" aria-label="Today's checked-in queue">
            <div><span>QR check-ins today</span><strong data-checked-in-today>{{ $progress['checkedInToday'] }}</strong></div>
            <div><span>Waiting ahead of you</span><strong data-waiting-ahead>{{ $progress['waitingAhead'] }}</strong></div>
            <div><span>Total ahead, including consultation</span><strong data-patients-ahead>{{ $progress['patientsAhead'] }}</strong></div>
            <div><span>Consulting now</span><strong data-now-consulting>{{ $progress['nowServing'] }}</strong></div>
        </div>
        <p class="queue-daily-note">Today's counts include only patients checked in by QR. Yesterday's queue is excluded.</p>
    @endif

    @if ($progress['queueStatus'] === 'waiting')
        <div class="queue-position-card" role="status">
            <span><i data-lucide="users-round"></i> Before your turn</span>
            <strong>{{ $progress['patientsAhead'] }}</strong>
            <span>{{ $progress['patientsAhead'] === 1 ? 'patient ahead' : 'patients ahead' }} · {{ $progress['waitRange'] }}</span>
        </div>
        <div class="queue-ahead-list">
            <p><strong>{{ $progress['consultingAhead'] }}</strong> consulting now · <strong>{{ $progress['waitingAhead'] }}</strong> still waiting ahead of you</p>
            @if ($progress['aheadQueues'])
                <ol aria-label="Queue numbers ahead of you">
                    @foreach ($progress['aheadQueues'] as $ahead)
                        <li><strong>{{ $ahead['number'] }}</strong><span>{{ $ahead['status'] }}@if($ahead['status'] === 'In consultation' && $ahead['room']) · {{ $ahead['room'] }}@endif</span></li>
                    @endforeach
                </ol>
            @else
                <p>You are next. No other checked-in queue is ahead of you.</p>
            @endif
            <small>Only queue numbers are shown to protect other patients' privacy.</small>
        </div>
    @endif

    <div class="journey-current" role="status">
        <span class="journey-current-icon"><i data-lucide="activity"></i></span>
        <div>
            <strong>{{ $progress['statusText'] }}</strong>
            <p>{{ $progress['queueHint'] }}</p>
        </div>
        <div class="journey-serving">
            <span>Currently consulting</span>
            <strong>{{ $progress['nowServing'] }}</strong>
            @if ($progress['nowServingRoom'])<small>{{ $progress['nowServingRoom'] }}</small>@endif
        </div>
    </div>

    <span class="journey-scroll-hint"><i data-lucide="move-horizontal"></i> Swipe to follow every checkpoint</span>
    <div class="journey-scroll">
        <div class="journey-steps" style="--journey-progress: {{ $progress['journeyPercent'] }}%" aria-label="Clinic visit checkpoints">
            @foreach ($checkpoints as $index => $checkpoint)
                <div class="journey-step {{ $checkpoint['state'] }}">
                    <span class="journey-node"><i data-lucide="{{ $checkpoint['icon'] }}"></i></span>
                    <span class="journey-index">0{{ $index + 1 }}</span>
                    <strong>{{ $checkpoint['title'] }}</strong>
                    <small class="journey-detail">{{ $checkpoint['detail'] }}</small>
                    <span class="journey-eta"><i data-lucide="clock-3"></i>{{ $checkpoint['eta'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
        <a class="btn btn-primary" href="{{ route('patient.payment', $appointment) }}">Pay consultation invoice</a>
    @endif
    <div class="journey-note"><i data-lucide="info"></i><span>Show your QR first, then complete height and weight measurements. Wait estimates use 10–20 minutes per patient and refresh when the doctor calls the next queue number. Actual wait can vary.</span></div>
</section>

@once
    <script>
        (() => {
            const startQueueUpdates = () => {
                document.querySelectorAll('[data-live-tracker]').forEach((tracker) => {
                    if (tracker.dataset.polling === 'true') return;
                    tracker.dataset.polling = 'true';

                    window.setInterval(async () => {
                        if (!document.body.contains(tracker)) return;

                        try {
                            const response = await fetch(tracker.dataset.progressUrl, {
                                headers: { Accept: 'text/html' },
                                credentials: 'same-origin',
                            });
                            if (!response.ok) return;

                            const html = await response.text();
                            const refreshed = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-live-tracker]');
                            if (refreshed) {
                                tracker.innerHTML = refreshed.innerHTML;
                                if (window.lucide) window.lucide.createIcons();
                            }
                        } catch (_) {
                            // Keep the last displayed queue state if the clinic connection is unavailable.
                        }
                    }, 15000);
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startQueueUpdates, { once: true });
            } else {
                startQueueUpdates();
            }
        })();
    </script>
@endonce
