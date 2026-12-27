<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Services\ClinicNoShowService;
use App\Services\ClinicalReportPdfService;
use App\Support\ClinicHours;
use App\Support\ClinicInputRules;
use App\Support\ScreeningEditor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class DoctorController extends Controller
{
    public function dashboard(Request $request)
    {
        // Doctor dashboard: focuses the doctor's active consultation and separated Outpatient / Medical Checkup queues.
        app(ClinicNoShowService::class)->expireDue();
        $doctor = $this->doctor();
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;
        $isClinicOpen = ClinicHours::isOpen();
        $isAfterHoursFinish = ClinicHours::isAfterHoursCompletionWindow();

        // Single query for doctor's own visits + unassigned clinic pool (eliminates duplicate Supabase fetch).
        $analyticsAppointments = Appointment::query()
            ->with(['patient', 'payment', 'queue', 'medicalRecord', 'screening'])
            ->where(function ($query) use ($doctor) {
                $query->where('doctor_id', $doctor->id)->orWhereNull('doctor_id');
            })
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')
            ->orderByDesc('id')
            ->get();

        $doctorOwn = $analyticsAppointments->where('doctor_id', $doctor->id)->values();
        $appointments = $doctorOwn;
        $klNow = ClinicHours::now();
        $todayDate = $klNow->toDateString();
        $todayAppointments = $appointments->filter(fn ($appointment) => $appointment->appointment_date->toDateString() === $todayDate
            && $appointment->appointment_status !== 'cancelled');

        $waitingQueues = ($isClinicOpen || $isAfterHoursFinish)
            ? ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', $todayDate)
                    ->where('appointment_status', '!=', 'cancelled')
                    ->where(function ($query) use ($doctor) {
                        $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
                    }))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.screening')
                ->orderBy('check_in_time')
                ->orderBy('id')
                ->get()
                ->filter(function ($q) use ($klNow, $isAfterHoursFinish) {
                    if ($isAfterHoursFinish) {
                        return $q->appointment->resolvedSlotWindow() === '20:00-22:00';
                    }
                    if (in_array($q->queue_status, ['called', 'in_consultation'], true)) {
                        return true;
                    }
                    return $klNow->lt($q->appointment->checkInDeadline()->addMinutes(30));
                })
                ->values()
            : collect();

        $clinicActiveQueues = ($isClinicOpen || $isAfterHoursFinish)
            ? ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', $todayDate)
                    ->where('appointment_status', '!=', 'cancelled'))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.screening')
                ->orderBy('check_in_time')
                ->orderBy('id')
                ->get()
                ->filter(function ($q) use ($klNow, $isAfterHoursFinish) {
                    if ($isAfterHoursFinish) {
                        return $q->appointment->resolvedSlotWindow() === '20:00-22:00';
                    }
                    if (in_array($q->queue_status, ['called', 'in_consultation'], true)) {
                        return true;
                    }
                    return $klNow->lt($q->appointment->checkInDeadline()->addMinutes(30));
                })
                ->values()
            : collect();

        $clinicCompletedToday = ClinicQueue::where('queue_status', 'completed')
            ->whereDate('completed_at', $todayDate)
            ->with(['appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.medicalRecord'])
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $filteredClinicActive = $serviceType
            ? $clinicActiveQueues->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === $serviceType)->values()
            : $clinicActiveQueues;

        $hasRemainingEveningQueue = $isAfterHoursFinish && $waitingQueues->isNotEmpty();
        $operationsOpen = $isClinicOpen || $hasRemainingEveningQueue;
        $isGraceWindow = $hasRemainingEveningQueue;

        $filteredWaitingQueues = $serviceType
            ? $waitingQueues->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === $serviceType)->values()
            : $waitingQueues;
        $activeConsultation = $waitingQueues->first(fn ($queue) => $queue->queue_status === 'in_consultation')
            ?? $waitingQueues->first(fn ($queue) => $queue->queue_status === 'called');
        $nextPatient = $filteredWaitingQueues->first(fn ($queue) => $queue->queue_status === 'waiting')
            ?? $waitingQueues->first(fn ($queue) => $queue->queue_status === 'waiting');
        $outpatientWaitingCount = $waitingQueues->filter(fn ($q) => $q->queue_status === 'waiting' && ($q->appointment->service_type ?? 'outpatient') === 'outpatient')->count();
        $checkupWaitingCount = $waitingQueues->filter(fn ($q) => $q->queue_status === 'waiting' && $q->appointment->service_type === 'medical_checkup')->count();
        $completedToday = $todayAppointments->filter(fn ($appointment) => $appointment->appointment_status === 'completed');
        $recentCompleted = $doctorOwn->where('appointment_status', 'completed')->take(5)->values();
        $consultationDurations = $completedToday
            ->map(fn ($appointment) => $appointment->queue?->called_at && $appointment->queue?->completed_at
                ? $appointment->queue->called_at->diffInMinutes($appointment->queue->completed_at)
                : null)
            ->filter(fn ($minutes) => $minutes !== null && $minutes >= 0);

        $now = today();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();

        $ownThisMonth = $doctorOwn->filter(fn ($a) => $a->appointment_date->betweenIncluded($monthStart, $monthEnd));
        $poolThisMonth = $analyticsAppointments->filter(fn ($a) => $a->appointment_date->betweenIncluded($monthStart, $monthEnd));

        $monthCompleted = $ownThisMonth->where('appointment_status', 'completed')->count();
        $totalCompletedAllTime = $doctorOwn->where('appointment_status', 'completed')->count();
        $monthOutpatientCount = $ownThisMonth->filter(fn ($a) => ($a->service_type ?? 'outpatient') === 'outpatient' && $a->appointment_status !== 'cancelled')->count();
        $monthCheckupCount = $ownThisMonth->filter(fn ($a) => $a->service_type === 'medical_checkup' && $a->appointment_status !== 'cancelled')->count();
        $monthNonCancelled = $ownThisMonth->where('appointment_status', '!=', 'cancelled')->count();
        $completionRateMonth = $monthNonCancelled > 0 ? (int) round(($monthCompleted / $monthNonCancelled) * 100) : 0;

        $isPaid = fn ($a) => $a->payment?->payment_status === 'paid';
        $isUnpaid = fn ($a) => $a->appointment_status !== 'cancelled'
            && ($a->payment?->payment_status === 'pending' || $a->appointment_status === 'payment_required');
        $isPendingVisit = fn ($a) => in_array($a->appointment_status, ['booked', 'awaiting_qr_scan', 'waiting', 'in_consultation'], true);
        $isCancelled = fn ($a) => $a->appointment_status === 'cancelled';

        $todayRevenue = (float) $doctorOwn->filter(fn ($a) => $a->appointment_date->isToday() && $isPaid($a))
            ->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0));
        $monthRevenue = (float) $ownThisMonth->filter($isPaid)
            ->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0));
        $totalRevenueAllTime = (float) $doctorOwn->filter($isPaid)
            ->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0));

        $unpaidCollection = $doctorOwn->filter($isUnpaid)->values();
        $unpaidCount = $unpaidCollection->count();
        $unpaidAmount = (float) $unpaidCollection->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? ($a->medicalRecord?->consultation_fee ?? 0)));
        $pendingVisitsCount = $analyticsAppointments->filter($isPendingVisit)->count();
        $cancelledMonthCount = $poolThisMonth->filter($isCancelled)->count();

        $dailyBuckets = collect(range(13, 0))->map(function (int $daysAgo) use ($now, $doctorOwn, $analyticsAppointments, $isPaid, $isUnpaid, $isPendingVisit, $isCancelled) {
            $day = $now->copy()->subDays($daysAgo);
            $dayKey = $day->toDateString();
            $ownDay = $doctorOwn->filter(fn ($a) => $a->appointment_date->toDateString() === $dayKey);
            $poolDay = $analyticsAppointments->filter(fn ($a) => $a->appointment_date->toDateString() === $dayKey);

            return [
                'label' => $day->format('d M'),
                'full_label' => $day->format('D, d M Y'),
                'profit' => round((float) $ownDay->filter($isPaid)->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0)), 2),
                'completed' => $ownDay->where('appointment_status', 'completed')->count(),
                'pending' => $poolDay->filter($isPendingVisit)->count(),
                'unpaid' => $ownDay->filter($isUnpaid)->count(),
                'cancelled' => $poolDay->filter($isCancelled)->count(),
            ];
        })->values();

        $monthlyBuckets = collect(range(5, 0))->map(function (int $monthsAgo) use ($now, $doctorOwn, $analyticsAppointments, $isPaid, $isUnpaid, $isPendingVisit, $isCancelled) {
            $mStart = $now->copy()->subMonthsNoOverflow($monthsAgo)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $ownM = $doctorOwn->filter(fn ($a) => $a->appointment_date->betweenIncluded($mStart, $mEnd));
            $poolM = $analyticsAppointments->filter(fn ($a) => $a->appointment_date->betweenIncluded($mStart, $mEnd));

            return [
                'label' => $mStart->format('M Y'),
                'full_label' => $mStart->format('F Y'),
                'profit' => round((float) $ownM->filter($isPaid)->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0)), 2),
                'completed' => $ownM->where('appointment_status', 'completed')->count(),
                'pending' => $poolM->filter($isPendingVisit)->count(),
                'unpaid' => $ownM->filter($isUnpaid)->count(),
                'cancelled' => $poolM->filter($isCancelled)->count(),
            ];
        })->values();

        $upcomingFollowUps = \App\Models\MedicalRecord::query()
            ->with(['patient', 'appointment.queue'])
            ->where('doctor_id', $doctor->id)
            ->whereNotNull('follow_up_date')
            ->whereDate('follow_up_date', '>=', today()->toDateString())
            ->orderBy('follow_up_date')
            ->limit(5)
            ->get();

        $unpaidAppointments = $unpaidCollection->take(5);

        return view('doctor.dashboard', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'waitingQueues' => $filteredWaitingQueues,
            'clinicActiveQueues' => $filteredClinicActive,
            'clinicCompletedToday' => $clinicCompletedToday,
            'clinicCompletedTodayCount' => $clinicCompletedToday->count(),
            'outpatientQueues' => $clinicActiveQueues->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === 'outpatient')->values(),
            'checkupQueues' => $clinicActiveQueues->filter(fn ($q) => $q->appointment->service_type === 'medical_checkup')->values(),
            'outpatientWaitingCount' => $outpatientWaitingCount,
            'checkupWaitingCount' => $checkupWaitingCount,
            'serviceType' => $serviceType,
            'slotWindows' => ClinicHours::slotWindowSummary(today()->toDateString()),
            'activeConsultation' => $activeConsultation,
            'nextPatient' => $nextPatient,
            'todayCompleted' => $completedToday->count(),
            'todayAppointments' => $todayAppointments->count(),
            'activeConsultationCount' => $waitingQueues->whereIn('queue_status', ['called', 'in_consultation'])->count(),
            'averageConsultationMinutes' => $consultationDurations->isEmpty() ? null : round($consultationDurations->avg(), 1),
            'pendingRecords' => $todayAppointments->filter(fn ($appointment) => in_array($appointment->appointment_status, ['called', 'in_consultation']) || $appointment->queue?->queue_status === 'called')->count(),
            'monthCompleted' => $monthCompleted,
            'totalCompletedAllTime' => $totalCompletedAllTime,
            'monthOutpatientCount' => $monthOutpatientCount,
            'monthCheckupCount' => $monthCheckupCount,
            'completionRateMonth' => $completionRateMonth,
            'todayRevenue' => $todayRevenue,
            'monthRevenue' => $monthRevenue,
            'totalRevenueAllTime' => $totalRevenueAllTime,
            'unpaidCount' => $unpaidCount,
            'unpaidAmount' => $unpaidAmount,
            'pendingVisitsCount' => $pendingVisitsCount,
            'cancelledMonthCount' => $cancelledMonthCount,
            'doctorChartSeries' => [
                'day' => $dailyBuckets,
                'month' => $monthlyBuckets,
            ],
            'upcomingFollowUps' => $upcomingFollowUps,
            'unpaidAppointments' => $unpaidAppointments,
            'recentCompleted' => $recentCompleted,
            'operationsOpen' => $operationsOpen,
            'isGraceWindow' => $isGraceWindow,
            'isAfterHoursFinish' => $hasRemainingEveningQueue,
        ]);
    }

    public function appointments(Request $request)
    {
        // Appointment list: supports filtering by Outpatient / Medical Checkup and 2-hour slot window.
        app(ClinicNoShowService::class)->expireDue();
        $doctor = $this->doctor();
        $search = trim((string) $request->query('search'));
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;
        $slotWindow = array_key_exists((string) $request->query('slot_window'), ClinicHours::SLOT_WINDOWS)
            ? $request->query('slot_window')
            : null;
        $appointments = Appointment::query()
            ->with(['patient', 'payment', 'queue', 'medicalRecord', 'screening'])
            ->where(function ($query) use ($doctor) {
                $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
            })
            ->when($serviceType, fn ($query) => $query->where('service_type', $serviceType))
            ->tap(fn ($query) => $this->applyAppointmentSearch($query, $search))
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get()
            ->when($slotWindow, fn ($items) => $items->filter(fn ($a) => $a->resolvedSlotWindow() === $slotWindow)->values());
        $appointmentRows = $appointments
            ->groupBy('patient_id')
            ->map(function ($items) {
                return [
                    'patient' => $items->first()->patient,
                    'appointments' => $items,
                    'outpatientAppointments' => $items->filter(fn ($a) => ($a->service_type ?? 'outpatient') === 'outpatient')->values(),
                    'checkupAppointments' => $items->filter(fn ($a) => $a->service_type === 'medical_checkup')->values(),
                    'latest' => $items->first(),
                    'dateRange' => $items->last()->appointment_date->format('M d, Y') . ' - ' . $items->first()->appointment_date->format('M d, Y'),
                ];
            })
            ->sortByDesc(fn ($row) => ($row['latest']->appointment_date->format('Y-m-d') . ' ' . $row['latest']->appointment_time->format('H:i:s')))
            ->values();

        return view('doctor.appointments.index', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'appointmentRows' => $appointmentRows,
            'search' => $search,
            'serviceType' => $serviceType,
            'slotWindow' => $slotWindow,
            'slotWindows' => ClinicHours::slotWindowSummary(today()->toDateString()),
        ]);
    }

    public function queue(Request $request)
    {
        // Patient queue page: separates Outpatient vs Medical Checkup queues cleanly in FCFS order + supports 2-hour slot filter.
        app(ClinicNoShowService::class)->expireDue();
        $doctor = $this->doctor();
        $search = $request->query('search');
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;
        $slotWindow = array_key_exists((string) $request->query('slot_window'), ClinicHours::SLOT_WINDOWS)
            ? $request->query('slot_window')
            : null;

        $klNow = ClinicHours::now();
        $todayDate = $klNow->toDateString();
        $isClinicOpen = ClinicHours::isOpen();
        $isAfterHoursFinish = ClinicHours::isAfterHoursCompletionWindow();

        $allWaiting = ($isClinicOpen || $isAfterHoursFinish)
            ? ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', $todayDate)
                    ->where('appointment_status', '!=', 'cancelled'))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.screening')
                ->tap(fn ($query) => $this->applyQueueSearch($query, $search))
                ->orderBy('check_in_time')
                ->orderBy('id')
                ->get()
                ->filter(function ($q) use ($klNow, $isAfterHoursFinish) {
                    if ($isAfterHoursFinish) {
                        return $q->appointment->resolvedSlotWindow() === '20:00-22:00';
                    }
                    if (in_array($q->queue_status, ['called', 'in_consultation'], true)) {
                        return true;
                    }
                    return $klNow->lt($q->appointment->checkInDeadline()->addMinutes(30));
                })
                ->values()
            : collect();

        $hasRemainingEveningQueue = $isAfterHoursFinish && $allWaiting->isNotEmpty();
        $operationsOpen = $isClinicOpen || $hasRemainingEveningQueue;
        $isGraceWindow = $hasRemainingEveningQueue;

        $waitingQueues = $allWaiting
            ->when($serviceType, fn ($items) => $items->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === $serviceType)->values())
            ->when($slotWindow, fn ($items) => $items->filter(fn ($q) => $q->appointment->resolvedSlotWindow() === $slotWindow)->values());

        $completedQueues = ClinicQueue::whereHas('appointment', fn ($query) => $query
                ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType)))
            ->where('queue_status', 'completed')
            ->whereDate('completed_at', $todayDate)
            ->with('appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.medicalRecord', 'appointment.screening')
            ->tap(fn ($query) => $this->applyQueueSearch($query, $search))
            ->orderByDesc('completed_at')
            ->orderByDesc('id')
            ->get();

        $paymentPendingQueues = $completedQueues->filter(fn ($q) =>
            $q->appointment?->payment?->payment_status === 'pending'
            || $q->appointment?->appointment_status === 'payment_required'
        )->values();

        return view('doctor.queue.index', [
            'doctor' => $doctor,
            'waitingQueues' => $waitingQueues,
            'outpatientQueues' => $allWaiting->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === 'outpatient')->values(),
            'checkupQueues' => $allWaiting->filter(fn ($q) => $q->appointment->service_type === 'medical_checkup')->values(),
            'serviceType' => $serviceType,
            'slotWindow' => $slotWindow,
            'slotWindows' => ClinicHours::slotWindowSummary(today()->toDateString()),
            'completedQueues' => $completedQueues,
            'paymentPendingQueues' => $paymentPendingQueues,
            'completedToday' => ClinicQueue::where('queue_status', 'completed')
                ->whereDate('completed_at', $todayDate)
                ->count(),
            'search' => $search,
            'operationsOpen' => $operationsOpen,
            'isGraceWindow' => $isGraceWindow,
            'isAfterHoursFinish' => $hasRemainingEveningQueue,
        ]);
    }

    public function queueDetail(ClinicQueue $clinicQueue)
    {
        // Queue detail page: opens the medicine, fee, screening review, and consultation form for one patient.
        $doctor = $this->doctor();
        $clinicQueue->load(['appointment.patient', 'appointment.payment', 'appointment.medicalRecord', 'appointment.screening']);

        abort_if($clinicQueue->appointment->doctor_id && $clinicQueue->appointment->doctor_id !== $doctor->id, 403);
        $eveningFinish = $this->isEveningFinishEligible($clinicQueue->appointment);
        $canOperate = ClinicHours::isOpen() || ($eveningFinish && in_array($clinicQueue->queue_status, ['waiting', 'called', 'in_consultation'], true));

        return view('doctor.queue.show', [
            'doctor' => $doctor,
            'queue' => $clinicQueue,
            'appointment' => $clinicQueue->appointment,
            'record' => $clinicQueue->appointment->medicalRecord,
            'operationsOpen' => $canOperate,
            'isGraceWindow' => $eveningFinish,
            'isAfterHoursFinish' => $eveningFinish,
        ]);
    }

    public function records(Request $request)
    {
        // History report page: lists completed consultation records for this doctor with Outpatient / Medical Checkup separation.
        $doctor = $this->doctor();
        $search = trim((string) $request->query('search'));
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;

        return view('doctor.records.index', [
            'doctor' => $doctor,
            'serviceType' => $serviceType,
            'records' => $doctor->medicalRecords()
                ->with(['patient', 'appointment.payment', 'appointment.queue', 'appointment.screening'])
                ->when($serviceType, fn ($query) => $query->whereHas('appointment', fn ($q) => $q->where('service_type', $serviceType)))
                ->tap(fn ($query) => $this->applyRecordSearch($query, $search))
                ->orderByDesc('record_date')->orderByDesc('id')
                ->get(),
            'completedAppointments' => $doctor->appointments()
                ->with(['patient', 'payment', 'queue', 'medicalRecord', 'screening'])
                ->where('appointment_status', 'completed')
                ->when($serviceType, fn ($query) => $query->where('service_type', $serviceType))
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')->orderByDesc('id')
                ->get(),
            'search' => $search,
        ]);
    }

    public function printRecord(Appointment $appointment)
    {
        // View / Print report function: shows one patient report in detailed invoice layout (Doctor view).
        $this->authorizeDoctorReport($appointment);
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);

        return view('admin.reports.print', [
            'appointments' => collect([$appointment]),
            'single' => true,
            'viewerRole' => 'doctor',
            'backRoute' => route('doctor.records.index'),
            'downloadRoute' => route('doctor.records.download', $appointment),
        ]);
    }

    public function downloadRecord(Appointment $appointment, ClinicalReportPdfService $pdf)
    {
        // Download report function: downloads one patient report as a real PDF matching the View 1:1.
        $this->authorizeDoctorReport($appointment);
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);

        $filename = 'blossom-report-' . str($appointment->patient->patient_name)->slug() . '-' . $appointment->appointment_date->format('Y-m-d') . '.pdf';

        return $pdf->download(collect([$appointment]), 'doctor', $filename);
    }

    public function showAppointment(Appointment $appointment)
    {
        $doctor = $this->doctor();
        $appointment->load(['patient', 'doctor', 'payment', 'queue', 'medicalRecord', 'screening.recorder']);
        abort_if($appointment->doctor_id && $appointment->doctor_id !== $doctor->id, 403);

        return view('doctor.appointments.show', [
            'doctor' => $doctor,
            'appointment' => $appointment,
        ]);
    }

    public function editScreening(Request $request, Appointment $appointment)
    {
        $doctor = $this->doctor();
        $appointment->load(['patient', 'doctor', 'queue', 'screening']);
        abort_if($appointment->doctor_id && $appointment->doctor_id !== $doctor->id, 403);

        $backUrl = ($request->query('from') === 'queue' && $appointment->queue)
            ? route('doctor.queue.show', $appointment->queue)
            : route('doctor.appointments.show', $appointment);

        return view('doctor.appointments.edit-screening', [
            'doctor' => $doctor,
            'appointment' => $appointment,
            'backUrl' => $backUrl,
        ]);
    }

    public function updateScreening(Request $request, Appointment $appointment)
    {
        $doctor = $this->doctor();
        abort_if($appointment->doctor_id && $appointment->doctor_id !== $doctor->id, 403);
        abort_if($appointment->appointment_status === 'cancelled', 409, 'Cannot update screening for a cancelled appointment.');
        if (! ClinicHours::isOpen() && ! $this->isEveningFinishEligible($appointment)) {
            return back()->with('status', 'Clinic operations are closed until 8:00 AM.');
        }
        ScreeningEditor::saveFromRequest($request, $appointment);

        $redirectTo = (string) $request->input('redirect_to', '');
        if ($redirectTo !== '' && str_starts_with($redirectTo, '/doctor/') && ! str_contains($redirectTo, '//')) {
            return redirect($redirectTo)->with('status', 'Vital signs & clinical screening updated and recalculated.');
        }

        return back()->with('status', 'Vital signs & clinical screening updated and recalculated.');
    }

    public function callNext(Request $request)
    {
        // Call next patient: assigns the next waiting queue (FCFS, optionally filtered by visit type) and opens its area.
        app(ClinicNoShowService::class)->expireDue();
        $isClinicOpen = ClinicHours::isOpen();
        $isAfterHoursFinish = ClinicHours::isAfterHoursCompletionWindow();
        if (! $isClinicOpen && ! $isAfterHoursFinish) {
            return redirect()->route('doctor.queue.index')
                ->with('status', 'Clinic operations are closed until 8:00 AM.');
        }
        $doctor = $this->doctor();
        $serviceType = in_array($request->input('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->input('service_type')
            : null;

        $result = DB::transaction(function () use ($doctor, $serviceType, $isAfterHoursFinish) {
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();

            $klNow = ClinicHours::now();
            $todayDate = $klNow->toDateString();
            $hasActiveConsultation = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', $todayDate)
                    ->where('doctor_id', $doctor->id))
                ->exists();

            if ($hasActiveConsultation) {
                return ['status' => 'active'];
            }

            $candidates = ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', $todayDate)
                    ->where('appointment_status', '!=', 'cancelled')
                    ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType))
                    ->where(function ($query) use ($doctor) {
                        $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
                    }))
                ->where('queue_status', 'waiting')
                ->with('appointment')
                ->orderBy('check_in_time')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->filter(function ($q) use ($klNow, $isAfterHoursFinish) {
                    if ($isAfterHoursFinish) {
                        return $q->appointment->resolvedSlotWindow() === '20:00-22:00';
                    }
                    return $klNow->lt($q->appointment->checkInDeadline()->addMinutes(30));
                });

            $queue = $candidates->first();

            if (! $queue) {
                return ['status' => 'empty'];
            }

            $calledAt = now();
            $queue->update([
                'queue_status' => 'called',
                'called_at' => $calledAt,
                'room' => $doctor->room,
            ]);

            $queue->appointment->update([
                'doctor_id' => $doctor->id,
                'appointment_status' => 'in_consultation',
            ]);

            return ['status' => 'called', 'queue' => $queue];
        });

        if ($result['status'] === 'active') {
            return redirect()->route('doctor.queue.index')->with('status', 'Complete your current consultation before calling the next patient.');
        }

        if ($result['status'] === 'empty') {
            if ($isAfterHoursFinish) {
                return redirect()->route('doctor.queue.index')->with('status', 'All 8:00 – 10:00 PM patients are completed. Clinic operations resume at 8:00 AM.');
            }
            $label = $serviceType === 'medical_checkup' ? 'Medical Checkup' : ($serviceType === 'outpatient' ? 'Outpatient' : 'waiting');
            return redirect()->route('doctor.queue.index')->with('status', "There are no {$label} patients waiting right now.");
        }

        $calledQueue = $result['queue'];
        return redirect()->route('doctor.queue.show', $calledQueue)
            ->with('status', "Called {$calledQueue->queue_number} ({$calledQueue->appointment->serviceTypeLabel()}).");
    }

    public function complete(Request $request, Appointment $appointment)
    {
        // Complete consultation: saves diagnosis, treatment, medicine, custom fee, and optional follow-up date.
        $doctor = $this->doctor();

        abort_if($appointment->doctor_id !== $doctor->id, 403);
        if (! ClinicHours::isOpen() && ! $this->isEveningFinishEligible($appointment)) {
            return redirect()->route('doctor.queue.index')
                ->with('status', 'Clinic operations are closed until 8:00 AM.');
        }

        $validated = $request->validate([
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['required', 'string', 'max:2000'],
            'medicine' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'prescription_record' => ['nullable', 'string', 'max:4000'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'follow_up_date' => ['nullable', 'date'],
            'follow_up_at' => ['nullable', 'date'],
        ]);

        abort_unless(in_array($appointment->queue?->queue_status, ['called', 'in_consultation']), 409, 'Call this patient before completing consultation.');
        $savedFee = 0.0;
        DB::transaction(function () use ($appointment, $validated, $doctor, &$savedFee) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $defaultFee = $appointment->isMedicalCheckup() ? 150.00 : 80.00;
            $fee = isset($validated['consultation_fee']) && $validated['consultation_fee'] !== ''
                ? round((float) $validated['consultation_fee'], 2)
                : $defaultFee;
            $savedFee = $fee;

            $followUpDate = ! empty($validated['follow_up_date'])
                ? \Carbon\Carbon::parse($validated['follow_up_date'])->toDateString()
                : (! empty($validated['follow_up_at']) ? \Carbon\Carbon::parse($validated['follow_up_at'])->toDateString() : null);

            $followUpAt = ! empty($validated['follow_up_date'])
                ? \Carbon\Carbon::parse($validated['follow_up_date'])->setTime(9, 0)
                : (! empty($validated['follow_up_at']) ? \Carbon\Carbon::parse($validated['follow_up_at']) : null);

            $appointment->medicalRecord()->updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $doctor->id,
                    'diagnosis' => $validated['diagnosis'],
                    'treatment' => $validated['treatment'],
                    'medicine' => $validated['medicine'] ?? null,
                    'consultation_fee' => $fee,
                    'notes' => $validated['notes'] ?? null,
                    'prescription_record' => $validated['prescription_record'] ?? null,
                    'follow_up_date' => $followUpDate,
                    'follow_up_at' => $followUpAt,
                    'record_date' => today(),
                ]
            );

            $existingPayment = $appointment->payment()->first();
            $invoice = $appointment->payment()->updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'payment_amount' => $fee,
                    'payment_method' => $existingPayment?->payment_method ?: 'FPX Online Banking',
                    'payment_status' => $existingPayment?->payment_status ?: 'pending',
                ]
            );
            $appointment->update(['appointment_status' => $invoice->payment_status === 'paid' ? 'completed' : 'payment_required']);
            $appointment->queue?->update([
                'queue_status' => 'completed',
                'completed_at' => now(),
            ]);
        });
        return redirect()->route('doctor.queue.index')->with('status', 'Consultation saved · Invoice set to RM ' . number_format($savedFee, 2) . '. The patient can now pay their invoice.');
    }

    public function profile()
    {
        // Doctor profile page: shows doctor account and profile settings.
        return view('doctor.profile', [
            'doctor' => $this->doctor(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        // Doctor profile update: saves doctor details, password, and avatar.
        $doctor = $this->doctor();
        if (is_string($request->input('email'))) {
            $request->merge(['email' => \Illuminate\Support\Str::lower(trim($request->input('email')))]);
        }
        $validated = $request->validate([
            'doctor_name' => ['required', ...ClinicInputRules::fullName()],
            'display_name' => ClinicInputRules::displayName(),
            'ic_number' => $request->filled('ic_number') && $request->input('ic_number') === $doctor->ic_number
                ? ['nullable', 'string', 'max:30']
                : ['nullable', ...ClinicInputRules::myKad()],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $doctor->phone_number)],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor->id), Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'gender' => ['nullable', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ClinicInputRules::address(),
            'room' => ['required', 'string', 'max:80'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', ClinicInputRules::password()],
        ], ClinicInputRules::messages());

        $displayName = array_key_exists('display_name', $validated) ? (filled($validated['display_name']) ? trim($validated['display_name']) : null) : $doctor->user?->display_name;
        unset($validated['display_name']);
        if (filled($validated['ic_number'] ?? null)) {
            $validated['ic_number'] = ClinicInputRules::formatMyKad($validated['ic_number']);
        }
        if (filled($validated['phone_number'] ?? null)) {
            $validated['phone_number'] = ClinicInputRules::formatPhone($validated['phone_number']);
        }

        $request->validate(['avatar_choice' => ['nullable', 'integer', 'between:1,6']]);
        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeAvatar($request, $doctor->avatar);
        } else {
            unset($validated['avatar']);
            if ($request->filled('avatar_choice')) $validated['avatar'] = 'images/avatars/bloom-' . (int) $request->avatar_choice . '.svg';
        }

        $password = $validated['password'] ?? null;
        unset($validated['current_password'], $validated['password'], $validated['password_confirmation']);

        $doctor->update($validated);
        $user = $doctor->user;
        $emailChanged = $user && strcasecmp((string) $user->email, (string) $validated['email']) !== 0;
        $userData = [
            'name' => $validated['doctor_name'],
            'display_name' => $displayName,
            'email' => $validated['email'],
        ];

        if ($user) {
            if ($password || $emailChanged) {
                $userData['remember_token'] = \Illuminate\Support\Str::random(60);
            }
            if ($password) {
                $userData['password'] = Hash::make($password);
            }
            if ($emailChanged) {
                $userData['email_verified_at'] = null;
                $userData['google_id'] = null;
            }
            $user->forceFill($userData)->save();
        }
        if ($password || $emailChanged) {
            $request->session()->regenerate();
        }

        return back()->with('status', 'Profile updated successfully.');
    }

    private function doctor()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'doctor' && $user->doctor, 403);

        return $user->doctor;
    }

    private function authorizeDoctorReport(Appointment $appointment): void
    {
        // Report security check: doctor can only open their own completed reports.
        $doctor = $this->doctor();
        $appointment->loadMissing('medicalRecord');

        abort_if($appointment->doctor_id !== $doctor->id || ! $appointment->medicalRecord, 404);
    }

    private function applyAppointmentSearch($query, ?string $search): void
    {
        \App\Support\ClinicSearch::apply($query, $search);
    }

    private function applyQueueSearch($query, ?string $search): void
    {
        \App\Support\ClinicSearch::apply($query, $search);
    }

    private function applyRecordSearch($query, ?string $search): void
    {
        \App\Support\ClinicSearch::apply($query, $search);
    }

    private function storeAvatar(Request $request, ?string $currentAvatar): string
    {
        // Profile picture upload: saves doctor avatar in public uploads folder.
        $directory = public_path('uploads/profiles');
        File::ensureDirectoryExists($directory);

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/') && ! str_contains($currentAvatar, '..')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $ext = strtolower((string) $file->extension());
        abort_unless(in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && @getimagesize($file->getRealPath()) !== false, 422, 'Uploaded avatar must be a valid image file.');
        $filename = 'doctor-' . $this->doctor()->id . '-' . \Illuminate\Support\Str::random(16) . '.' . $ext;
        $file->move($directory, $filename);

        return 'uploads/profiles/' . basename($filename);
    }

    private function isEveningFinishEligible(Appointment $appointment): bool
    {
        return ClinicHours::isAfterHoursCompletionWindow()
            && $appointment->appointment_date->isToday()
            && $appointment->resolvedSlotWindow() === '20:00-22:00';
    }

    private function idSearch(?string $search): ?string
    {
        // ID search helper: converts search text like #1 into patient ID 1.
        $id = ltrim(trim((string) $search), '#');

        return ctype_digit($id) ? $id : null;
    }
}
