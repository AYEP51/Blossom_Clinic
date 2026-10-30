@php
    $checkpoints = [
        ['title' => 'Booking', 'icon' => 'calendar-check', 'state' => $progress['bookingState'], 'detail' => $progress['bookingDetail'], 'eta' => $progress['bookingEta']],
        ['title' => 'Symptom pre-check', 'icon' => 'clipboard-check', 'state' => $progress['symptomState'], 'detail' => $progress['symptomDetail'], 'eta' => 'Before your visit'],
        ['title' => 'Height & weight', 'icon' => 'ruler', 'state' => $progress['vitalsState'], 'detail' => $progress['vitalsDetail'], 'eta' => $progress['vitalsEta']],
        ['title' => 'Queue', 'icon' => 'list-ordered', 'state' => $progress['queueState'], 'detail' => $progress['queueDetail'], 'eta' => $progress['queueEta']],
        ['title' => 'Consultation', 'icon' => 'stethoscope', 'state' => $progress['consultationState'], 'detail' => $progress['consultationDetail'], 'eta' => $progress['consultationEta']],
        ['title' => 'Medicine', 'icon' => 'pill', 'state' => $progress['medicineState'], 'detail' => $progress['medicineDetail'], 'eta' => $progress['medicineEta']],
        ['title' => 'Visit complete', 'icon' => 'flag-triangle-right', 'state' => $progress['endState'], 'detail' => $progress['endDetail'], 'eta' => $progress['endEta']],
    ];
@endphp

<section class="panel patient-tracker" data-live-tracker data-progress-url="{{ route('patient.queue.progress', $appointment) }}">
    <div class="journey-heading">
        <div>
            <span class="eyebrow">Your visit, step by step</span>
            <h2>Your care journey</h2>
            <p class="muted">Follow each checkpoint from booking through medicine collection.</p>
        </div>
        <span class="live-indicator"><span></span> Live updates · every 15 sec</span>
    </div>

    <div class="journey-current" role="status">
        <span class="journey-current-icon"><i data-lucide="activity"></i></span>
        <div>
            <strong>{{ $progress['statusText'] }}</strong>
            <p>{{ $progress['queueHint'] }}</p>
        </div>
        <div class="journey-serving">
            <span>Now serving</span>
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

    <div class="journey-note"><i data-lucide="info"></i><span>Live wait estimates begin after clinic QR check-in, when your FCFS queue position is assigned. From then, estimates use a 10-minute consultation interval and adjust as the doctor calls patients. Actual wait can vary.</span></div>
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
