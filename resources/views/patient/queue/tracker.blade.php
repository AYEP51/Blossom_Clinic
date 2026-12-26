@php
    $checkpoints = $progress['steps'] ?? [
        ['title' => 'Booking', 'icon' => 'calendar-check', 'state' => $progress['bookingState']],
        ['title' => 'QR check-in', 'icon' => 'scan-line', 'state' => $progress['queueState']],
        ['title' => 'Height & weight', 'icon' => 'ruler', 'state' => $progress['vitalsState']],
        ['title' => 'Temperature', 'icon' => 'thermometer', 'state' => $progress['temperatureState'] ?? 'upcoming'],
        ['title' => 'Consultation', 'icon' => 'stethoscope', 'state' => $progress['consultationState']],
        ['title' => 'Payment', 'icon' => 'credit-card', 'state' => $progress['paymentState']],
        ['title' => 'Medicine', 'icon' => 'pill', 'state' => $progress['medicineState'] ?? 'upcoming'],
        ['title' => 'Complete', 'icon' => 'flag-triangle-right', 'state' => $progress['endState']],
    ];
@endphp


<section class="panel patient-tracker" data-live-tracker data-progress-url="{{ route('patient.queue.progress', $appointment) }}">
    <div class="journey-heading">
        <div>
            <span class="eyebrow">Your visit, step by step · {{ $progress['serviceTypeLabel'] ?? $appointment->serviceTypeLabel() }}</span>
            <h2>Your care journey</h2>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="status-pill {{ $appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $progress['serviceTypeLabel'] ?? $appointment->serviceTypeLabel() }}</span>
            <span class="live-indicator"><span></span> Live updates · every 15 sec</span>
        </div>
    </div>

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

    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:4px;">
        <span class="journey-scroll-hint"><i data-lucide="move-horizontal"></i> Single-row connected visit tracker</span>
        <div class="flow-status-legend" aria-label="Flow status legend">
            <span class="flow-legend-item"><i class="dot-red"></i> Not started</span>
            <span class="flow-legend-item"><i class="dot-yellow"></i> In progress</span>
            <span class="flow-legend-item"><i class="dot-green"></i> Completed</span>
        </div>
    </div>
    <div class="journey-scroll">
        <div class="journey-steps" style="--steps-count: {{ count($checkpoints) }}; --journey-progress: {{ $progress['journeyPercent'] }}%" aria-label="Clinic visit checkpoints">
            @foreach ($checkpoints as $checkpoint)
                <div class="journey-step {{ $checkpoint['state'] }}">
                    <span class="journey-node"><i data-lucide="{{ $checkpoint['icon'] }}"></i></span>
                    <strong>{{ $checkpoint['title'] }}</strong>
                </div>
            @endforeach
        </div>
    </div>

    @if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'pending')
        <a class="btn btn-primary" href="{{ route('patient.payment', $appointment) }}" style="margin-top:12px;"><i data-lucide="credit-card" aria-hidden="true"></i> Pay consultation invoice</a>
    @endif
    <div class="journey-note"><i data-lucide="info"></i><span>Live tracker refreshes automatically every 15 seconds as staff screening and consultation progress.</span></div>
</section>

@once
    <script>
        (() => {
            const startQueueUpdates = () => {
                document.querySelectorAll('[data-live-tracker]').forEach((tracker) => {
                    if (tracker.dataset.polling === 'true') return;
                    tracker.dataset.polling = 'true';

                    window.setInterval(async () => {
                        if (document.hidden || !document.body.contains(tracker) || window.blossomQueueRequestPending) return;
                        window.blossomQueueRequestPending = true;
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
                                const activeStage = refreshed.querySelector('.journey-step.active > strong')?.textContent?.trim();
                                const complete = refreshed.querySelector('.journey-step:last-child.done');
                                document.querySelectorAll('[data-current-stage]').forEach((node) => {
                                    node.textContent = complete ? 'Complete' : (activeStage || 'Booking');
                                });
                                if (complete) {
                                    tracker.style.transition = 'opacity .35s ease';
                                    tracker.style.opacity = '0';
                                    window.setTimeout(() => {
                                        tracker.remove();
                                        const path = window.location.pathname;
                                        if (/\/patient\/(dashboard|outpatient|medical-checkup|queue)(\/)?$/.test(path)) {
                                            window.location.reload();
                                        }
                                    }, 380);
                                    return;
                                }
                                if (window.lucide) window.lucide.createIcons();
                            }
                        } catch (_) {
                            // Keep the last displayed queue state if the clinic connection is unavailable.
                        } finally {
                            window.blossomQueueRequestPending = false;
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
