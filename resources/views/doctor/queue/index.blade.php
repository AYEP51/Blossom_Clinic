@extends('layouts.app')

@section('title', 'Patient Queue - Blossom Clinic')
@section('eyebrow', 'Doctor / Patient Queue')
@section('page_title', 'Patient Queue')

@section('content')
    {{-- Doctor queue page: doctor calls next patient and opens consultation form. --}}
    <div class="grid">
        @if (!($operationsOpen ?? true))
            <section class="slim-alert-ribbon is-rose">
                <span class="slim-alert-icon"><i data-lucide="moon" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>Clinic Operations Closed (After 10:00 PM – 8:00 AM)</strong> · <span class="muted">All 8:00 – 10:00 PM queue patients are finished. Queue calling &amp; edits resume at 8:00 AM.</span></div>
            </section>
        @elseif ($isAfterHoursFinish ?? $isGraceWindow ?? false)
            <section class="slim-alert-ribbon is-amber">
                <span class="slim-alert-icon"><i data-lucide="clock-alert" aria-hidden="true"></i></span>
                <div class="slim-alert-copy"><strong>After-Hours Completion Mode (Past 10:00 PM)</strong> · <span class="muted">Outpatient bookings are closed. Finishing remaining 8:00 – 10:00 PM slot patients only until all are called and completed.</span></div>
            </section>
        @endif

        <section class="metric-grid kpi-strip-slim">
            <div class="metric-card is-paid-glow"><span class="metric-icon"><i data-lucide="stethoscope"></i></span><div><div class="metric-value">{{ $outpatientQueues->where('queue_status', 'waiting')->count() }}</div><span class="muted">Waiting Outpatient</span></div></div>
            <div class="metric-card is-pending-glow"><span class="metric-icon"><i data-lucide="heart-pulse"></i></span><div><div class="metric-value">{{ $checkupQueues->where('queue_status', 'waiting')->count() }}</div><span class="muted">Waiting Medical Checkup</span></div></div>
            <div class="metric-card kpi-glow-violet"><span class="metric-icon"><i data-lucide="door-open"></i></span><div><div class="metric-value">{{ $doctor->room }}</div><span class="muted">Consultation Room</span></div></div>
            <div class="metric-card kpi-glow-sky"><span class="metric-icon"><i data-lucide="check-check"></i></span><div><div class="metric-value">{{ $completedToday }}</div><span class="muted">Completed Today</span></div></div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <div>
                    <h2>Called & Waiting Patients (FCFS)</h2>
                    <div class="action-bar" style="margin-top:6px;">
                        <a class="btn {{ !$serviceType ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.queue.index', ['search' => $search]) }}">All ({{ $outpatientQueues->count() + $checkupQueues->count() }})</a>
                        <a class="btn {{ $serviceType === 'outpatient' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.queue.index', ['service_type' => 'outpatient', 'search' => $search]) }}">Outpatient ({{ $outpatientQueues->count() }})</a>
                        <a class="btn {{ $serviceType === 'medical_checkup' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('doctor.queue.index', ['service_type' => 'medical_checkup', 'search' => $search]) }}">Medical Checkup ({{ $checkupQueues->count() }})</a>
                    </div>
                </div>
                <div class="action-bar">
                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                        @csrf
                        <button class="btn btn-primary" type="submit" @disabled(!($operationsOpen ?? true))><i data-lucide="megaphone"></i> Call Next Patient</button>
                    </form>
                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                        @csrf
                        <input type="hidden" name="service_type" value="outpatient">
                        <button class="btn btn-secondary btn-small" type="submit" @disabled(!($operationsOpen ?? true))>Next Outpatient</button>
                    </form>
                    <form method="POST" action="{{ route('doctor.queue.call-next') }}">
                        @csrf
                        <input type="hidden" name="service_type" value="medical_checkup">
                        <button class="btn btn-secondary btn-small" type="submit" @disabled(!($operationsOpen ?? true))>Next Checkup</button>
                    </form>
                </div>
            </div>
            <form class="search-form search-unified" method="GET" action="{{ route('doctor.queue.index') }}">
                @if ($serviceType)
                    <input type="hidden" name="service_type" value="{{ $serviceType }}">
                @endif
                @if ($slotWindow ?? null)
                    <input type="hidden" name="slot_window" value="{{ $slotWindow }}">
                @endif
                <div class="search-primary-row">
                    <div class="search-input-wrap">
                        <i data-lucide="search" aria-hidden="true"></i>
                        <input name="search" value="{{ $search }}" placeholder="Search #ID, patient, queue, status, date, or room...">
                    </div>
                    <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if ($search || ($slotWindow ?? null))
                        <a class="text-link" href="{{ route('doctor.queue.index', ['service_type' => $serviceType]) }}">Clear</a>
                    @endif
                </div>
            </form>
            @if (!empty($slotWindows))
                <div class="slot-capacity-strip" aria-label="Filter queue by 2-hour slot window">
                    <a class="slot-cap-pill {{ empty($slotWindow) ? 'is-active' : '' }}" href="{{ route('doctor.queue.index', ['service_type' => $serviceType, 'search' => $search]) }}"><span>All Slots</span></a>
                    @foreach ($slotWindows as $win)
                        <a class="slot-cap-pill {{ ($slotWindow ?? null) === $win['key'] ? 'is-active' : '' }} {{ $win['is_full'] ? 'is-full' : '' }}" href="{{ route('doctor.queue.index', ['service_type' => $serviceType, 'slot_window' => $win['key'], 'search' => $search]) }}">
                            <span>{{ $win['short_label'] }}</span>
                            <small>{{ $win['booked'] }}/{{ $win['capacity'] }}</small>
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Queue</th>
                            <th>Visit Type</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Doctor / Room</th>
                            <th>Temp / Screening</th>
                            <th>Payment</th>
                            <th>Check-In</th>
                            <th>Status</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($waitingQueues as $queue)
                            @php($scr = $queue->appointment->screening)
                            @php($ownedByOther = $queue->appointment->doctor_id && $queue->appointment->doctor_id !== $doctor->id)
                            <tr>
                                <td><strong>{{ $queue->queue_number }}</strong></td>
                                <td><span class="status-pill {{ $queue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment->serviceTypeLabel() }}</span></td>
                                <td><strong>#{{ $queue->appointment->patient->id }}</strong></td>
                                <td>{{ $queue->appointment->patient->patient_name }}<br><span class="muted">{{ $queue->appointment->patient->ic_number }}</span></td>
                                <td>
                                    @if ($queue->appointment->doctor)
                                        <strong>{{ $queue->appointment->doctor->doctor_name }}</strong><br><span class="muted">{{ $queue->room ?? $queue->appointment->doctor->room }}</span>
                                    @else
                                        <span class="muted">Waiting pool</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $scr?->temperature_c !== null ? number_format((float) $scr->temperature_c, 1).' °C' : 'Temp —' }}
                                    @if ($queue->appointment->isMedicalCheckup())
                                        <br><span class="muted">{{ $scr ? $scr->clinicalSummary()['completed_count'] : 0 }}/5 screening</span>
                                    @endif
                                </td>
                                <td><span class="status-pill pill-compact {{ ($queue->appointment->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ $queue->appointment->payment?->payment_status ?? 'pending' }}</span></td>
                                <td>{{ $queue->check_in_time?->format('h:i A') ?? '-' }}</td>
                                <td><span class="status-pill {{ $queue->queue_status === 'called' ? 'warning' : 'success' }}">{{ str_replace('_', ' ', $queue->queue_status) }}</span></td>
                                <td>
                                    @if ($ownedByOther)
                                        <span class="status-pill pill-compact" title="Currently handled by {{ $queue->appointment->doctor->doctor_name }}">With {{ $queue->appointment->doctor->doctor_name }}</span>
                                    @else
                                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('doctor.queue.show', $queue) }}" title="Open Consultation Area" aria-label="Open Consultation Area"><i data-lucide="file-pen-line" aria-hidden="true"></i></a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">No waiting patients.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel panel-slim">
            <div class="panel-title">
                <h2>Completed Today (All Doctors)</h2>
                <span class="status-pill success">{{ $completedQueues->count() }} done · All Doctors</span>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Queue</th>
                            <th>Visit Type</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Doctor (Room)</th>
                            <th>Payment</th>
                            <th>Completed</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($completedQueues as $queue)
                            @php($isOwnCompleted = $queue->appointment->doctor_id === $doctor->id)
                            <tr>
                                <td><strong>{{ $queue->queue_number }}</strong></td>
                                <td><span class="status-pill pill-compact {{ $queue->appointment->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $queue->appointment->serviceTypeLabel() }}</span></td>
                                <td><strong>#{{ $queue->appointment->patient->id }}</strong></td>
                                <td>{{ $queue->appointment->patient->patient_name }}</td>
                                <td><strong>{{ $queue->appointment->doctor?->doctor_name ?? '—' }}</strong> <span class="muted">({{ $queue->room ?? $queue->appointment->doctor?->room ?? '—' }})</span></td>
                                <td><span class="status-pill pill-compact {{ ($queue->appointment->payment?->payment_status ?? 'pending') === 'paid' ? 'success' : 'warning' }}">{{ ucfirst($queue->appointment->payment?->payment_status ?? 'pending') }}</span></td>
                                <td>{{ $queue->completed_at?->format('h:i A') ?? '-' }}</td>
                                <td class="action-bar">
                                    @if ($isOwnCompleted)
                                        <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('doctor.queue.show', $queue) }}" title="View Queue" aria-label="View Queue"><i data-lucide="eye" aria-hidden="true"></i></a>
                                        @if ($queue->appointment->medicalRecord)
                                            <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('doctor.records.print', $queue->appointment) }}" title="View Report" aria-label="View Report"><i data-lucide="file-text" aria-hidden="true"></i></a>
                                        @endif
                                    @else
                                        <span class="status-pill pill-compact">By {{ $queue->appointment->doctor?->doctor_name ?? 'Doctor' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">No completed patients today.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
