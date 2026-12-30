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

    @php
        $clinicRooms = $progress['clinicRooms'] ?? [];
        $activeRoomsCount = collect($clinicRooms)->where('active', true)->count();
        $waitingAheadList = collect($progress['aheadQueues'] ?? []);
    @endphp

    @if ($progress['queueStatus'] === 'waiting')
        <div class="queue-live-board" role="status" aria-label="Live queue position and consultation rooms">
            <div class="qlb-metrics">
                <div class="qlb-metric is-highlight">
                    <span class="qlb-label"><i data-lucide="users-round"></i> Before your turn</span>
                    <div class="qlb-val-row">
                        <strong class="qlb-val">{{ $progress['patientsAhead'] }}</strong>
                        <small>{{ $progress['patientsAhead'] === 1 ? 'patient ahead' : 'patients ahead' }}</small>
                    </div>
                    <small class="qlb-sub">{{ $progress['waitingAhead'] }} waiting · {{ $activeRoomsCount }} in room</small>
                </div>
                <div class="qlb-metric">
                    <span class="qlb-label"><i data-lucide="ticket-check"></i> Your Queue</span>
                    <div class="qlb-val-row">
                        <strong class="qlb-val">{{ $progress['queueNumber'] ?? '—' }}</strong>
                    </div>
                    <small class="qlb-sub">{{ $progress['serviceTypeLabel'] ?? $appointment->serviceTypeLabel() }}</small>
                </div>
                <div class="qlb-metric">
                    <span class="qlb-label"><i data-lucide="clock-3"></i> Est. Wait</span>
                    <div class="qlb-val-row">
                        <strong class="qlb-val qlb-val-sm">{{ $progress['waitRange'] }}</strong>
                    </div>
                    <small class="qlb-sub">{{ $progress['checkedInToday'] }} checked in today</small>
                </div>
                <div class="qlb-metric">
                    <span class="qlb-label"><i data-lucide="door-open"></i> Now Serving</span>
                    <div class="qlb-val-row">
                        <strong class="qlb-val">{{ $progress['nowServing'] }}</strong>
                    </div>
                    <small class="qlb-sub">{{ $progress['nowServingRoom'] ?: 'Clinic rooms' }}</small>
                </div>
            </div>

            @if (!empty($clinicRooms))
                <div class="queue-room-grid" aria-label="Live consultation rooms">
                    @foreach ($clinicRooms as $roomInfo)
                        <div class="queue-room-chip {{ $roomInfo['active'] ? 'is-active' : 'is-available' }}">
                            <div class="queue-room-top">
                                <span class="queue-room-name"><i data-lucide="door-closed"></i> {{ $roomInfo['room'] }}</span>
                                <span class="queue-room-dot" aria-hidden="true"></span>
                            </div>
                            <div class="queue-room-body">
                                <strong>{{ $roomInfo['active'] ? ($roomInfo['queue_number'] ?: '—') : 'Available' }}</strong>
                                <small>{{ $roomInfo['active'] ? $roomInfo['status'] : 'Ready for next' }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="queue-line-strip">
                <div class="queue-line-chips" aria-label="Queue numbers ahead of you">
                    @forelse ($waitingAheadList as $idx => $ahead)
                        <span class="queue-line-chip {{ $ahead['status'] === 'In consultation' ? 'is-consulting' : '' }}">
                            <em class="qlc-idx">#{{ $idx + 1 }}</em>
                            <strong>{{ $ahead['number'] }}</strong>
                            <small>{{ $ahead['status'] === 'In consultation' ? 'In room' . ($ahead['room'] ? ' · ' . $ahead['room'] : '') : 'Waiting' }}</small>
                        </span>
                    @empty
                        <span class="queue-line-empty">You are next — no other checked-in queue is ahead of you.</span>
                    @endforelse
                    @if ($progress['queueNumber'])
                        <span class="queue-line-chip is-you">
                            <em class="qlc-idx">YOU</em>
                            <strong>{{ $progress['queueNumber'] }}</strong>
                        </span>
                    @endif
                </div>
                <small class="queue-privacy-note">Only queue numbers &amp; room numbers are shown to protect privacy.</small>
            </div>
        </div>
    @else
        <div class="journey-current journey-current-slim" role="status">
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
        @if (!empty($clinicRooms))
            <div class="queue-room-grid queue-room-grid-slim" aria-label="Live consultation rooms">
                @foreach ($clinicRooms as $roomInfo)
                    <div class="queue-room-chip {{ $roomInfo['active'] ? 'is-active' : 'is-available' }}">
                        <div class="queue-room-top">
                            <span class="queue-room-name"><i data-lucide="door-closed"></i> {{ $roomInfo['room'] }}</span>
                            <span class="queue-room-dot" aria-hidden="true"></span>
                        </div>
                        <div class="queue-room-body">
                            <strong>{{ $roomInfo['active'] ? ($roomInfo['queue_number'] ?: '—') : 'Available' }}</strong>
                            <small>{{ $roomInfo['active'] ? $roomInfo['status'] : 'Ready for next' }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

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
