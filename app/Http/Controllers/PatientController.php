<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\ClinicNoShowService;
use App\Services\ClinicalReportPdfService;
use App\Services\HostedPaymentGateway;
use App\Support\ClinicCodes;
use App\Support\ClinicHours;
use App\Support\ClinicInputRules;
use App\Support\ClinicProfile;
use App\Support\QueueProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PatientController extends Controller
{
    public function dashboard()
    {
        // Patient dashboard: shows active appointment, queue number, and payment summary.
        app(ClinicNoShowService::class)->expireDue();
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();

        $activeAppointment = $appointments->first(fn ($appointment) => $this->isActiveVisit($appointment, todayOnly: true));
        $activeQueue = $activeAppointment?->queue;
        $missedAppointment = $appointments->first(fn ($appointment) => $appointment->missed_check_in_at?->isToday());
        $journeyAppointment = $activeAppointment;
        $latestVitalsAppointment = $activeAppointment ?? $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status === 'completed'
            && $appointment->payment?->payment_status !== 'paid');
        $latestClinicalSummary = $this->buildLatestClinicalSummary($appointments);
        $journeyProgress = $journeyAppointment ? QueueProgress::build($journeyAppointment) : null;
        $clinicRooms = $journeyProgress['clinicRooms'] ?? QueueProgress::clinicRoomBoard();
        $waitingClinicCount = ClinicQueue::where('queue_status', 'waiting')
            ->whereDate('check_in_time', today())
            ->count();
        $upcomingFollowUps = $patient->medicalRecords()
            ->with(['doctor', 'appointment'])
            ->where(function ($query) {
                $query->whereDate('follow_up_date', '>=', today())
                    ->orWhere(function ($nested) {
                        $nested->whereNull('follow_up_date')
                            ->whereDate('follow_up_at', '>=', today());
                    });
            })
            ->orderByRaw('COALESCE(follow_up_date, DATE(follow_up_at)) ASC')
            ->get();

        $upcomingAdvanceBookings = $appointments
            ->filter(fn ($appointment) => $appointment->appointment_date->gt(today()) && $this->isActiveVisit($appointment, todayOnly: false))
            ->sortBy(fn ($appointment) => $appointment->appointment_date->format('Y-m-d') . ' ' . \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))
            ->values();

        return view('patient.dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'recentAppointments' => $appointments->take(5),
            'recordsCount' => $patient->medicalRecords()->count(),
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'missedAppointment' => $missedAppointment,
            'journeyAppointment' => $journeyAppointment,
            'latestVitalsAppointment' => $latestVitalsAppointment,
            'latestClinicalSummary' => $latestClinicalSummary,
            'journeyProgress' => $journeyProgress,
            'clinicRooms' => $clinicRooms,
            'waitingClinicCount' => $waitingClinicCount,
            'upcomingFollowUps' => $upcomingFollowUps,
            'upcomingAdvanceBookings' => $upcomingAdvanceBookings,
            'completedCount' => $appointments->filter(fn ($appointment) => $appointment->careStatus() === 'Completed')->count(),
            'checkedInToday' => $journeyProgress['checkedInToday'] ?? ClinicQueue::whereDate('check_in_time', today())->count(),
            'outstandingPayment' => $appointments
                ->pluck('payment')
                ->filter(fn ($payment) => $payment && $payment->payment_status === 'pending')
                ->sum('payment_amount'),
            'nowServing' => $this->nowServingQueueNumber(),
        ]);
    }

    public function createAppointment(Request $request)
    {
        // Booking page: shows selected Mon-Sat day's 7 independent 2-hour windows (max 10 patients each) and symptoms list.
        app(ClinicNoShowService::class)->expireDue();
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $today = today()->toDateString();
        $outpatientOpen = ClinicHours::isOutpatientBookingOpen();
        $afterHoursCheckupOnly = ! $outpatientOpen;
        $klNow = ClinicHours::now();
        $closedBookingReason = $afterHoursCheckupOnly
            ? ($klNow->isSunday() ? 'sunday' : ($klNow->hour < 8 ? 'before_opening' : 'after_10pm'))
            : null;
        $nextOpenDate = ClinicHours::nextOpenDate();
        $minDate = $afterHoursCheckupOnly ? $nextOpenDate : $today;
        $maxDate = $minDate;
        $selectedDate = $minDate;

        $bookedSlots = Appointment::whereNotNull('active_slot_key')
            ->whereDate('appointment_date', today())
            ->orderBy('appointment_time')
            ->get(['appointment_date', 'appointment_time'])
            ->groupBy(fn ($appointment) => $appointment->appointment_date->format('Y-m-d'))
            ->map(fn ($items) => $items->map(fn ($appointment) => \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->values());

        $slotWindows = ClinicHours::slotWindowSummary($selectedDate);
        $availableWindows = ClinicHours::availableSlotWindows($selectedDate);
        $selectedDateIsSunday = \Carbon\Carbon::parse($selectedDate, ClinicHours::TIMEZONE)->isSunday();
        $selectedServiceType = $afterHoursCheckupOnly
            ? 'medical_checkup'
            : (in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
                ? $request->query('service_type')
                : old('service_type', 'outpatient'));
        $patient = $this->patient();
        $pendingPayment = $this->pendingPaymentForPatient($patient->id);

        return view('patient.appointments.create', [
            'bookingOpen' => true,
            'outpatientBookingOpen' => $outpatientOpen,
            'afterHoursCheckupOnly' => $afterHoursCheckupOnly,
            'closedBookingReason' => $closedBookingReason,
            'nextOpenDate' => $nextOpenDate,
            'nextOpening' => ClinicHours::nextOpening(),
            'patient' => $patient,
            'pendingPayment' => $pendingPayment,
            'symptoms' => ['Fever', 'Cough', 'Sore Throat', 'Headache', 'Muscle Ache', 'Fatigue', 'Nausea', 'Shortness of Breath'],
            'timeSlots' => $outpatientOpen
                ? array_values(array_diff($this->todayTimeSlots(), $bookedSlots->get($today, collect())->all()))
                : [],
            'bookedSlots' => $bookedSlots,
            'slotWindows' => $slotWindows,
            'availableWindows' => $availableWindows,
            'selectedServiceType' => $selectedServiceType,
            'selectedDate' => $selectedDate,
            'selectedDateIsSunday' => $selectedDateIsSunday,
            'minDate' => $minDate,
            'maxDate' => $maxDate,
            'today' => $today,
        ]);
    }

    public function showAppointment(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);
        $appointment->load(['patient', 'doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening']);

        return view('patient.appointments.show', [
            'appointment' => $appointment,
        ]);
    }

    public function appointments(Request $request)
    {
        // My appointment page: lists booking records with Pay or Queue action.
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening']);
        $this->applyAppointmentSearch($query, $search);
        $appointments = $query->orderByDesc('appointment_date')->orderByDesc('appointment_time')->orderByDesc('id')->get();

        return view('patient.appointments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'upcomingAppointments' => $appointments->filter(fn ($appointment) => $appointment->appointment_status !== 'cancelled' && $appointment->careStatus() !== 'Completed'),
            'completedAppointments' => $appointments->filter(fn ($appointment) => $appointment->careStatus() === 'Completed'),
            'search' => $search,
        ]);
    }

    public function storeAppointment(Request $request)
    {
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
        $pendingPayment = $this->pendingPaymentForPatient($this->patient()->id);
        if ($pendingPayment) {
            return redirect()->route('patient.appointments.create')
                ->withErrors(['payment' => 'Please complete your pending payment to proceed with booking.'])
                ->with('pending_payment_block', true);
        }

        $outpatientOpen = ClinicHours::isOutpatientBookingOpen();
        $requestedService = $request->input('service_type');
        if (! $outpatientOpen && $requestedService !== 'medical_checkup') {
            return back()
                ->withErrors(['appointment_time' => 'Outpatient bookings are closed (available Monday to Saturday, 8:00 AM–10:00 PM). Please book an advance Medical Checkup for the next clinic day instead.'])
                ->withInput();
        }

        // Appointment booking function: reserves a Mon-Sat 2-hour window (max 10 patients independently per window) or legacy exact slot.
        $today = today()->toDateString();
        $nextOpenDate = ClinicHours::nextOpenDate();
        $minAllowedDate = $outpatientOpen ? $today : $nextOpenDate;
        $maxDate = $minAllowedDate;
        $hasSlotWindow = $request->filled('slot_window');
        $effectiveServiceType = $outpatientOpen
            ? ($request->input('service_type') ?: 'outpatient')
            : 'medical_checkup';

        $rules = [
            'service_type' => ['nullable', Rule::in(['outpatient', 'medical_checkup'])],
            'appointment_date' => ['nullable', 'date', "after_or_equal:{$minAllowedDate}", "before_or_equal:{$maxDate}"],
            'symptom_details' => $effectiveServiceType === 'medical_checkup'
                ? ['nullable', 'array']
                : ['required', 'array', 'min:1'],
            'symptom_details.*' => ['string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
        if ($hasSlotWindow) {
            $rules['slot_window'] = ['required', Rule::in(array_keys(ClinicHours::SLOT_WINDOWS))];
            $rules['appointment_time'] = ['nullable', 'date_format:H:i'];
        } else {
            $rules['appointment_time'] = ['required', 'date_format:H:i', Rule::in($this->todayTimeSlots())];
        }

        $validated = $request->validate($rules);

        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $serviceType = $validated['service_type'] ?? ($outpatientOpen ? 'outpatient' : 'medical_checkup');
        $bookingDate = $validated['appointment_date'] ?? ($outpatientOpen ? $today : $nextOpenDate);
        if (! $outpatientOpen && $bookingDate < $nextOpenDate) {
            return back()->withErrors(['appointment_date' => 'After 10:00 PM, Medical Checkup bookings must be scheduled for the next open clinic day or later.'])->withInput();
        }
        if (\Carbon\Carbon::parse($bookingDate, ClinicHours::TIMEZONE)->isSunday()) {
            return back()->withErrors(['appointment_date' => 'Clinic is closed on Sundays. Please choose a Monday to Saturday date.'])->withInput();
        }
        $slotWindow = $hasSlotWindow
            ? $validated['slot_window']
            : ClinicHours::windowForTime($validated['appointment_time']);

        if (! $slotWindow || ! isset(ClinicHours::SLOT_WINDOWS[$slotWindow])) {
            return back()->withErrors(['appointment_time' => 'Please choose a valid clinic time slot between 8:00 AM and 10:00 PM.'])->withInput();
        }

        $windowSummary = ClinicHours::slotWindowSummary($bookingDate)[$slotWindow] ?? null;
        if ($hasSlotWindow && (! $windowSummary || $windowSummary['is_past'])) {
            return back()->withErrors(['slot_window' => 'This time slot window has already closed. Please choose an open slot.'])->withInput();
        }
        if ($windowSummary && $windowSummary['is_full']) {
            $errorKey = $hasSlotWindow ? 'slot_window' : 'appointment_time';
            return back()->withErrors([$errorKey => 'This time slot is full (10/10 patients). Please choose another available slot.'])->withInput();
        }

        $appointmentTime = $hasSlotWindow
            ? ClinicHours::SLOT_WINDOWS[$slotWindow]['start']
            : $validated['appointment_time'];
        $activeSlotKey = $hasSlotWindow
            ? null
            : ClinicCodes::activeSlotKey($bookingDate, $validated['appointment_time']);
        $patientId = $this->patient()->id;

        $outcome = Cache::lock("clinic-booking-{$bookingDate}-{$slotWindow}", 10)
            ->block(5, fn () => DB::transaction(function () use ($bookingDate, $validated, $serviceType, $slotWindow, $appointmentTime, $activeSlotKey, $patientId, $hasSlotWindow) {
                if (! $hasSlotWindow && $activeSlotKey && Appointment::where('active_slot_key', $activeSlotKey)->lockForUpdate()->exists()) {
                    return ['error' => 'This appointment date and time is already booked. Please choose another slot.', 'field' => 'appointment_time'];
                }

                $bookedInWindow = ClinicHours::slotWindowSummary($bookingDate)[$slotWindow]['booked'] ?? 0;

                if ($bookedInWindow >= ClinicHours::SLOT_CAPACITY) {
                    return [
                        'error' => 'This time slot is full (10/10 patients). Please choose another available slot.',
                        'field' => $hasSlotWindow ? 'slot_window' : 'appointment_time',
                    ];
                }

                $appointment = Appointment::create([
                    'patient_id' => $patientId,
                    'doctor_id' => null,
                    'appointment_date' => $bookingDate,
                    'appointment_time' => $appointmentTime,
                    'slot_window' => $hasSlotWindow ? $slotWindow : null,
                    'service_type' => $serviceType,
                    'active_slot_key' => $activeSlotKey,
                    'symptom_details' => $serviceType === 'medical_checkup' ? ($validated['symptom_details'] ?? []) : $validated['symptom_details'],
                    'reason' => filled(trim((string) ($validated['reason'] ?? '')))
                        ? trim((string) $validated['reason'])
                        : ($serviceType === 'medical_checkup' ? 'Medical checkup screening' : 'Consultation for selected symptoms'),
                    'appointment_status' => 'awaiting_qr_scan',
                ]);

                $appointment->queue()->create([
                    'queue_status' => 'awaiting_scan',
                    'room' => 'Pending doctor',
                ]);

                $appointment->qrCode()->create([
                    'patient_id' => $patientId,
                    'qr_code' => ClinicCodes::uniqueQrCode('BC'),
                    'status' => 'active',
                ]);

                return ['appointment' => $appointment];
            }));

        if (isset($outcome['error'])) {
            return back()
                ->withErrors([$outcome['field'] => $outcome['error']])
                ->withInput();
        }

        $targetRoute = $outcome['appointment']->service_type === 'medical_checkup'
            ? 'patient.medical-checkup'
            : 'patient.outpatient';

        return redirect()->route($targetRoute)
            ->with('status', 'Appointment booked! Show your QR code at clinic reception during your 2-hour slot window.');
    }

    public function outpatient(Request $request)
    {
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $search = trim((string) $request->query('search'));
        $baseQuery = fn () => $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->where('service_type', 'outpatient')
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id');

        $activeVisit = $this->pickPrimaryActiveVisit($baseQuery()->get());

        $historyQuery = $baseQuery();
        $this->applyAppointmentSearch($historyQuery, $search);
        $appointments = $historyQuery->get();

        return view('patient.outpatient', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeVisit' => $activeVisit,
            'progress' => $activeVisit ? QueueProgress::build($activeVisit) : null,
            'search' => $search,
        ]);
    }

    public function medicalCheckup(Request $request)
    {
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $search = trim((string) $request->query('search'));
        $baseQuery = fn () => $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->where('service_type', 'medical_checkup')
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id');

        $activeVisit = $this->pickPrimaryActiveVisit($baseQuery()->get());

        $historyQuery = $baseQuery();
        $this->applyAppointmentSearch($historyQuery, $search);
        $appointments = $historyQuery->get();

        return view('patient.medical-checkup', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeVisit' => $activeVisit,
            'progress' => $activeVisit ? QueueProgress::build($activeVisit) : null,
            'search' => $search,
        ]);
    }

    public function payment(Appointment $appointment)
    {
        // Patient payment page: shows FPX payment status for this appointment.
        $this->authorizePatientAppointment($appointment);
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
        $appointment->refresh();
        if (! $appointment->medicalRecord || ! $appointment->payment) {
            return redirect()->route('patient.queue.status', $appointment)->with('status', 'Payment becomes available after your consultation.');
        }

        return view('patient.payment', [
            'patient' => $this->patient(),
            'appointment' => $appointment->load(['doctor', 'payment', 'queue', 'qrCode']),
            'nowServing' => $this->nowServingQueueNumber(),
        ]);
    }

    public function payments(Request $request)
    {
        // Payment record page: lists patient payment history and receipt links.
        $patient = $this->patient();
        $search = $request->query('search');
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();

        return view('patient.payments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'payments' => Payment::whereHas('appointment', fn ($query) => $query->where('patient_id', $patient->id))->where(fn ($q) => $q->where('payment_status','paid')->orWhereHas('appointment.medicalRecord'))
                ->with(['appointment.doctor', 'appointment.queue', 'appointment.patient'])
                ->tap(fn ($query) => $this->applyPaymentSearch($query, $search))
                ->orderByDesc('payment_date')->orderByDesc('id')
                ->get(),
            'paidTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment?->payment_status === 'paid')->sum('payment_amount'),
            'pendingTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment && $payment->payment_status === 'pending')->sum('payment_amount'),
            'search' => $search,
        ]);
    }

    public function pay(Request $request, Appointment $appointment, HostedPaymentGateway $gateway)
    {
        // Payment confirm function: starts the FPX checkout for pending payment.
        $this->authorizePatientAppointment($appointment);
    app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
    $appointment->refresh()->load(['payment', 'patient', 'doctor']);

    abort_unless($appointment->medicalRecord && $appointment->payment, 409, 'Complete consultation before payment.');
    $request->validate([
        'payment_method' => ['required', Rule::in(['FPX Online Banking'])],
    ]);

    if ($appointment->payment?->payment_status !== 'pending') {
        return redirect()->route('patient.appointments.index')
            ->with('status', 'This payment session is no longer active. Please book a new appointment slot.');
    }

    $gateway->createCheckout($appointment->payment);
    return redirect()->route('patient.payment.checkout', $appointment->payment);
}

    public function receipt(Payment $payment)
    {
        // Receipt function: prints official receipt after payment is paid.
        $payment->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']);
        abort_if($payment->appointment->patient_id !== $this->patient()->id, 403);

        if ($payment->payment_status !== 'paid') {
            return redirect()->route('patient.payments.index')
                ->with('status', 'Receipt is available only after payment is completed.');
        }

        return view('patient.payments.receipt', [
            'patient' => $this->patient(),
            'payment' => $payment,
            'appointment' => $payment->appointment,
        ]);
    }

    public function queueActivation(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        abort_if($appointment->appointment_status === 'cancelled', 409);

        return redirect()->route('patient.queue.index')
            ->with('status', 'Show your saved booking QR at the clinic camera to receive your queue number.');
    }

    public function scanQr(Appointment $appointment)
    {
        // Browser compatibility route. Clinic hardware checks patients in through
        // the token-protected API after its camera decodes the QR code.
        $this->authorizePatientAppointment($appointment);

        abort_if($appointment->appointment_status === 'cancelled', 409);

        return redirect()->route('patient.queue.status', $appointment)
            ->with('status', 'Show your booking QR code to the clinic scanner to receive a queue number.');
    }

    public function queueStatus(Appointment $appointment)
    {
        // Queue status page: shows patient queue number and patients ahead.
        $this->authorizePatientAppointment($appointment);
        app(ClinicNoShowService::class)->expireDue();
        $appointment->refresh();
        $appointment->load(['doctor', 'payment', 'queue', 'qrCode', 'screening']);
        return view('patient.queue.status', [
            'patient' => $this->patient(),
            'appointment' => $appointment,
            'progress' => QueueProgress::build($appointment),
            'nowServing' => $this->nowServingQueueNumber(),
        ]);
    }

    public function queueLive(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);
        app(ClinicNoShowService::class)->expireDue();
        $appointment->refresh();
        $appointment->load(['queue', 'payment', 'medicalRecord', 'screening']);
        $progress = QueueProgress::build($appointment);
        return response()->json([
            'queue_number' => $appointment->queue?->queue_number,
            'appointment_status' => $appointment->appointment_status,
            'missed_check_in' => (bool) $appointment->missed_check_in_at,
            'queue_status' => $appointment->queue?->queue_status,
            'room' => $appointment->queue?->room,
            'now_serving' => $progress['nowServing'],
            'checked_in_today' => $progress['checkedInToday'],
            'waiting_ahead' => $appointment->queue?->check_in_time?->isToday() ? $progress['waitingAhead'] : null,
            'patients_ahead' => $appointment->queue?->check_in_time?->isToday() ? $progress['patientsAhead'] : null,
            'clinic_rooms' => $progress['clinicRooms'],
            'consulting_now' => $progress['consultingNowCount'],
        ]);
    }

    public function queueProgress(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);
        $appointment->load(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening']);

        return view('patient.queue.tracker', [
            'appointment' => $appointment,
            'progress' => QueueProgress::build($appointment),
        ]);
    }

    public function queue(Request $request)
    {
        // My queue page: shows live queue progress for the patient.
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord']);
        $this->applyAppointmentSearch($query, $search);
        $appointments = $query->orderByDesc('appointment_date')->orderByDesc('appointment_time')->orderByDesc('id')->get();
        $activeAppointment = $appointments->first(fn ($appointment) => $this->isActiveVisit($appointment, todayOnly: true));
        $activeQueue = $activeAppointment?->queue;
        $progress = $activeAppointment ? QueueProgress::build($activeAppointment) : null;

        return view('patient.queue.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'patientsAhead' => $progress['patientsAhead'] ?? 0,
            'progress' => $progress,
            'nowServing' => $this->nowServingQueueNumber(),
            'search' => $search,
        ]);
    }

    public function history()
    {
        // Patient history page: shows past booking, payment, queue, and report status.
        return view('patient.history', [
            'patient' => $this->patient(),
            'appointments' => $this->patient()->appointments()
                ->with(['doctor', 'payment', 'queue', 'medicalRecord'])
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')->orderByDesc('id')
                ->get(),
        ]);
    }

    public function printReport(MedicalRecord $medicalRecord)
    {
        $patient = $this->patient();
        abort_if($medicalRecord->patient_id !== $patient->id, 404);
        $medicalRecord->load(['doctor', 'appointment.patient', 'appointment.payment', 'appointment.queue', 'appointment.screening']);

        return view('admin.reports.print', [
            'appointments' => collect([$medicalRecord->appointment]),
            'single' => true,
            'viewerRole' => 'patient',
            'backRoute' => route('patient.records.report', $medicalRecord),
            'downloadRoute' => route('patient.records.download', $medicalRecord),
        ]);
    }

    public function downloadReport(MedicalRecord $medicalRecord, ClinicalReportPdfService $pdf)
    {
        $patient = $this->patient();
        abort_if($medicalRecord->patient_id !== $patient->id, 404);
        $medicalRecord->load(['doctor', 'appointment.patient', 'appointment.payment', 'appointment.queue', 'appointment.screening']);

        $filename = 'blossom-report-' . str($patient->patient_name)->slug() . '-' . $medicalRecord->appointment->appointment_date->format('Y-m-d') . '.pdf';

        return $pdf->download(collect([$medicalRecord->appointment]), 'patient', $filename);
    }

    public function report(?MedicalRecord $medicalRecord = null)
    {
        // Patient report page: shows latest or selected medical report.
        $patient = $this->patient();
        $record = $medicalRecord?->exists
            ? $medicalRecord
            : $patient->medicalRecords()->with(['doctor', 'appointment.payment', 'appointment.screening'])->latest('record_date')->first();

        abort_if($record && $record->patient_id !== $patient->id, 404);

        $record?->load(['doctor', 'appointment.payment', 'appointment.queue', 'appointment.screening']);

        return view('patient.records.report', [
            'patient' => $patient,
            'record' => $record,
            'screeningChecklist' => $record?->appointment?->screening?->patientSafeSummary(),
        ]);
    }

    public function records(Request $request)
    {
        // Consultation records page: searchable patient medical records.
        $patient = $this->patient();
        $search = $request->query('search');

        return view('patient.records.index', [
            'patient' => $patient,
            'records' => $patient->medicalRecords()
                ->with(['doctor', 'appointment.payment', 'appointment.queue'])
                ->tap(fn ($query) => \App\Support\ClinicSearch::apply($query, $search))
                ->orderByDesc('record_date')->orderByDesc('id')
                ->get(),
            'search' => $search,
        ]);
    }

    public function menu(Request $request)
    {
        // Clinic menu page: shows clinic services, map, contact, and announcements.
        $search = trim((string) $request->query('search'));
        $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($search)) . '%';
        $doctors = Doctor::when($search !== '', fn ($query) => $query->where(fn ($sub) => $sub
                ->whereRaw("LOWER(doctor_name) LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("LOWER(specialization) LIKE ? ESCAPE '!'", [$like])
                ->orWhereRaw("LOWER(room) LIKE ? ESCAPE '!'", [$like])))
            ->orderBy('doctor_name')
            ->get();

        return view('patient.menu', [
            'patient' => $this->patient(),
            'doctors' => $doctors,
            'services' => [
                ['name' => 'General Consultation', 'room' => 'Room 2', 'duration' => '20 min', 'description' => 'General health review, diagnosis, and treatment advice.'],
                ['name' => 'Symptom Pre-Check', 'room' => 'Online', 'duration' => '5 min', 'description' => 'Patient symptom selection before appointment confirmation.'],
                ['name' => 'Follow-Up Review', 'room' => 'Room 5', 'duration' => '15 min', 'description' => 'Follow-up consultation for existing records and recovery progress.'],
                ['name' => 'Pharmacy Collection', 'room' => 'Room 12', 'duration' => '10 min', 'description' => 'Medicine collection after consultation completion.'],
            ],
            'announcements' => [
                'Queue numbers (A001+ Outpatient / B001+ Medical Checkup) are assigned automatically upon QR check-in within your booked 2-hour slot.',
                'Please arrive and scan your QR within your chosen Monday–Saturday 2-hour appointment window.',
                'Medication collection is handled at Room 12 after consultation.',
            ],
            'clinicInfo' => ClinicProfile::details(),
            'mapEmbedUrl' => ClinicProfile::mapEmbedUrl(),
            'search' => $search,
        ]);
    }

    public function profile()
    {
        // Patient profile page: shows personal details and profile photo form.
        return view('patient.profile', [
            'patient' => $this->patient(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        // Patient profile update: saves personal details, password, and avatar.
        $patient = $this->patient();
        if (is_string($request->input('email'))) {
            $request->merge(['email' => \Illuminate\Support\Str::lower(trim($request->input('email')))]);
        }
        $icRules = $request->input('ic_number') === $patient->ic_number
            ? ['required', 'string']
            : ['required', ...ClinicInputRules::myKad()];
        $validated = $request->validate([
            'patient_name' => ['required', ...ClinicInputRules::fullName()],
            'display_name' => ClinicInputRules::displayName(),
            'ic_number' => [...$icRules, Rule::unique('patients', 'ic_number')->ignore($patient->id)],
            'phone_number' => ['required', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $patient->phone_number)],
            'email' => ['required', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient->id), Rule::unique('users', 'email')->ignore($patient->user_id)],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ClinicInputRules::address(),
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', ClinicInputRules::password()],
        ], ClinicInputRules::messages());

        $displayName = array_key_exists('display_name', $validated) ? (filled($validated['display_name']) ? trim($validated['display_name']) : null) : $patient->user?->display_name;
        unset($validated['display_name']);

        $request->validate(['avatar_choice' => ['nullable', 'integer', 'between:1,6']]);
        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeAvatar($request, $patient->avatar);
        } else {
            unset($validated['avatar']);
            if ($request->filled('avatar_choice')) $validated['avatar'] = 'images/avatars/bloom-' . (int) $request->avatar_choice . '.svg';
        }

        $password = $validated['password'] ?? null;
        unset($validated['current_password'], $validated['password'], $validated['password_confirmation']);

        $patient->update($validated);
        $user = $patient->user;
        $emailChanged = $user && strcasecmp((string) $user->email, (string) $validated['email']) !== 0;
        $userData = [
            'name' => $validated['patient_name'],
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

    private function patient()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'patient' && $user->patient, 403);

        return $user->patient;
    }

    private function pickPrimaryActiveVisit($appointments): ?Appointment
    {
        $todayActive = $appointments->first(fn (Appointment $appointment) => $this->isActiveVisit($appointment, todayOnly: true));
        if ($todayActive) {
            return $todayActive;
        }

        return $appointments
            ->filter(fn (Appointment $appointment) => $this->isActiveVisit($appointment, todayOnly: false))
            ->sortBy(fn (Appointment $appointment) => $appointment->appointment_date->format('Y-m-d') . ' ' . \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))
            ->first();
    }

    private function isActiveVisit(Appointment $appointment, bool $todayOnly = true): bool
    {
        $dateOk = $todayOnly
            ? $appointment->appointment_date->isToday()
            : $appointment->appointment_date->gte(today());

        if (! $dateOk) {
            return false;
        }

        if (in_array($appointment->appointment_status, ['completed', 'cancelled'], true)) {
            return false;
        }

        if ($appointment->medicalRecord && $appointment->payment?->payment_status === 'paid') {
            return false;
        }

        return true;
    }

    /**
     * Merge each clinical metric independently across the patient's newest non-cancelled visits
     * so an Outpatient visit refreshes Height/Weight/BMI/Temp without wiping prior Medical Checkup labs.
     */
    private function buildLatestClinicalSummary($appointments): array
    {
        $eligible = $appointments->filter(fn (Appointment $a) => $a->appointment_status !== 'cancelled');
        $sourceLabel = fn (Appointment $a): string => $a->serviceTypeLabel() . ' · ' . $a->appointment_date->format('d M Y');

        $heightAppt = $eligible->first(fn (Appointment $a) => $a->height_cm !== null || $a->prototype_demo_height_cm !== null);
        $weightAppt = $eligible->first(fn (Appointment $a) => $a->weight_kg !== null);
        $bmiAppt = $eligible->first(fn (Appointment $a) => $a->bmi !== null);
        $tempAppt = $eligible->first(fn (Appointment $a) => $a->screening?->temperature_c !== null);
        $bloodAppt = $eligible->first(fn (Appointment $a) => $a->screening && $a->screening->hasBloodTest());
        $urineAppt = $eligible->first(fn (Appointment $a) => $a->screening && $a->screening->hasUrineTest());

        $bloodBadge = $bloodAppt?->screening?->patientPanelBadge('blood_test');
        $urineBadge = $urineAppt?->screening?->patientPanelBadge('urine_test');

        return [
            'height' => $heightAppt ? [
                'value' => $heightAppt->height_cm !== null
                    ? $heightAppt->displayHeight()
                    : $heightAppt->prototype_demo_height_cm . ' cm',
                'source' => $sourceLabel($heightAppt),
            ] : null,
            'weight' => $weightAppt ? [
                'value' => number_format((float) $weightAppt->weight_kg, 1) . ' kg',
                'source' => $sourceLabel($weightAppt),
            ] : null,
            'bmi' => $bmiAppt ? [
                'value' => number_format((float) $bmiAppt->bmi, 2),
                'bmi_value' => (float) $bmiAppt->bmi,
                'bmi_category' => $bmiAppt->bmiCategory(),
                'tone' => $bmiAppt->bmiCategory()['tone'] ?? null,
                'source' => $sourceLabel($bmiAppt),
            ] : null,
            'temp' => $tempAppt ? [
                'value' => number_format((float) $tempAppt->screening->temperature_c, 1) . ' °C',
                'source' => $sourceLabel($tempAppt),
            ] : null,
            'blood' => ($bloodAppt && $bloodBadge) ? [
                'label' => $bloodBadge['label'],
                'tone' => $bloodBadge['tone'],
                'source' => $sourceLabel($bloodAppt),
            ] : null,
            'urine' => ($urineAppt && $urineBadge) ? [
                'label' => $urineBadge['label'],
                'tone' => $urineBadge['tone'],
                'source' => $sourceLabel($urineAppt),
            ] : null,
        ];
    }

    private function authorizePatientAppointment(Appointment $appointment): void
    {
        // Security check: patient can only open their own appointment.
        abort_if($appointment->patient_id !== $this->patient()->id, 403);
    }

    private function applyAppointmentSearch($query, ?string $search): void
    {
        \App\Support\ClinicSearch::apply($query, $search);
    }

    private function applyPaymentSearch($query, ?string $search): void
    {
        \App\Support\ClinicSearch::apply($query, $search);
    }

    private function todayTimeSlots(): array
    {
        return \App\Support\ClinicHours::availableTimes();
    }

    private function pendingPaymentForPatient(int $patientId): ?Payment
    {
        return Payment::query()
            ->with(['appointment.queue'])
            ->where('payment_status', 'pending')
            ->whereHas('appointment', fn ($query) => $query
                ->where('patient_id', $patientId)
                ->where('appointment_status', '!=', 'cancelled'))
            ->latest('id')
            ->first();
    }

    private function nowServingQueueNumber(): string
    {
        // Now serving helper: gets the latest called queue number for today.
        return ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
            ->whereDate('called_at', today())
            ->latest('called_at')
            ->value('queue_number') ?? '-';
    }

    private function storeAvatar(Request $request, ?string $currentAvatar): string
    {
        // Profile picture upload: saves patient avatar in public uploads folder.
        $directory = public_path('uploads/profiles');
        File::ensureDirectoryExists($directory);

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/') && ! str_contains($currentAvatar, '..')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $ext = strtolower((string) $file->extension());
        abort_unless(in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && @getimagesize($file->getRealPath()) !== false, 422, 'Uploaded avatar must be a valid image file.');
        $filename = 'patient-' . $this->patient()->id . '-' . \Illuminate\Support\Str::random(16) . '.' . $ext;
        $file->move($directory, $filename);

        return 'uploads/profiles/' . basename($filename);
    }

}
