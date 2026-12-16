<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\ClinicNoShowService;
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

        $activeAppointment = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeQueue = $activeAppointment?->queue;
        $missedAppointment = $appointments->first(fn ($appointment) => $appointment->missed_check_in_at?->isToday());
        $journeyAppointment = $activeAppointment ?? $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status === 'completed');
        $journeyProgress = $journeyAppointment ? QueueProgress::build($journeyAppointment) : null;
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

        return view('patient.dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'recentAppointments' => $appointments->take(5),
            'recordsCount' => $patient->medicalRecords()->count(),
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'missedAppointment' => $missedAppointment,
            'journeyAppointment' => $journeyAppointment,
            'journeyProgress' => $journeyProgress,
            'upcomingFollowUps' => $upcomingFollowUps,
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
        // Booking page: shows today's available 2-hour windows (max 10 patients) and symptoms list.
        app(ClinicNoShowService::class)->expireDue();
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $today = today()->toDateString();
        $bookedSlots = Appointment::whereNotNull('active_slot_key')
            ->whereDate('appointment_date', today())
            ->orderBy('appointment_time')
            ->get(['appointment_date', 'appointment_time'])
            ->groupBy(fn ($appointment) => $appointment->appointment_date->format('Y-m-d'))
            ->map(fn ($items) => $items->map(fn ($appointment) => \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->values());

        $slotWindows = ClinicHours::slotWindowSummary($today);
        $availableWindows = ClinicHours::availableSlotWindows($today);
        $selectedServiceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : old('service_type', 'outpatient');

        return view('patient.appointments.create', [
            'bookingOpen' => ClinicHours::isOpen(),
            'nextOpening' => ClinicHours::nextOpening(),
            'patient' => $this->patient(),
            'symptoms' => ['Fever', 'Cough', 'Sore Throat', 'Headache', 'Muscle Ache', 'Fatigue', 'Nausea', 'Shortness of Breath'],
            'timeSlots' => array_values(array_diff($this->todayTimeSlots(), $bookedSlots->get($today, collect())->all())),
            'bookedSlots' => $bookedSlots,
            'slotWindows' => $slotWindows,
            'availableWindows' => $availableWindows,
            'selectedServiceType' => $selectedServiceType,
            'today' => $today,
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
        if (! ClinicHours::isOpen()) {
            return back()->withErrors(['appointment_time' => 'Bookings are closed. Please book during clinic hours, Monday to Saturday, 8:00 AM–11:00 PM (Malaysia time).']);
        }
        // Appointment booking function: reserves a same-day 2-hour window (max 10 patients) or legacy exact slot.
        $today = today()->toDateString();
        $hasSlotWindow = $request->filled('slot_window');

        $rules = [
            'service_type' => ['nullable', Rule::in(['outpatient', 'medical_checkup'])],
            'symptom_details' => ['required', 'array', 'min:1'],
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

        $serviceType = $validated['service_type'] ?? 'outpatient';
        $slotWindow = $hasSlotWindow
            ? $validated['slot_window']
            : ClinicHours::windowForTime($validated['appointment_time']);

        if (! $slotWindow || ! isset(ClinicHours::SLOT_WINDOWS[$slotWindow])) {
            return back()->withErrors(['appointment_time' => 'Please choose a valid clinic time slot between 8:00 AM and 10:00 PM.'])->withInput();
        }

        $windowSummary = ClinicHours::slotWindowSummary($today)[$slotWindow] ?? null;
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
            : ClinicCodes::activeSlotKey($today, $validated['appointment_time']);
        $patientId = $this->patient()->id;

        $outcome = Cache::lock("clinic-booking-{$today}-{$slotWindow}", 10)
            ->block(5, fn () => DB::transaction(function () use ($today, $validated, $serviceType, $slotWindow, $appointmentTime, $activeSlotKey, $patientId, $hasSlotWindow) {
                if (! $hasSlotWindow && $activeSlotKey && Appointment::where('active_slot_key', $activeSlotKey)->lockForUpdate()->exists()) {
                    return ['error' => 'This appointment date and time is already booked. Please choose another slot.', 'field' => 'appointment_time'];
                }

                $bookedInWindow = \App\Support\ClinicHours::slotWindowSummary($today)[$slotWindow]['booked'] ?? 0;

                if ($bookedInWindow >= ClinicHours::SLOT_CAPACITY) {
                    return [
                        'error' => 'This time slot is full (10/10 patients). Please choose another available slot.',
                        'field' => $hasSlotWindow ? 'slot_window' : 'appointment_time',
                    ];
                }

                $appointment = Appointment::create([
                    'patient_id' => $patientId,
                    'doctor_id' => null,
                    'appointment_date' => $today,
                    'appointment_time' => $appointmentTime,
                    'slot_window' => $hasSlotWindow ? $slotWindow : null,
                    'service_type' => $serviceType,
                    'active_slot_key' => $activeSlotKey,
                    'symptom_details' => $validated['symptom_details'],
                    'reason' => $validated['reason'] ?? ($serviceType === 'medical_checkup' ? 'Medical checkup screening' : 'Consultation for selected symptoms'),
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

        return redirect()->route('patient.queue.status', $outcome['appointment']);
    }

    public function outpatient()
    {
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->where('service_type', 'outpatient')
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();
        $activeVisit = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status !== 'cancelled');

        return view('patient.outpatient', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeVisit' => $activeVisit,
            'progress' => $activeVisit ? QueueProgress::build($activeVisit) : null,
        ]);
    }

    public function medicalCheckup()
    {
        app(ClinicNoShowService::class)->expireDue();
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->where('service_type', 'medical_checkup')
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();
        $activeVisit = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status !== 'cancelled');

        return view('patient.medical-checkup', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeVisit' => $activeVisit,
            'progress' => $activeVisit ? QueueProgress::build($activeVisit) : null,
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
        $appointment->load(['doctor', 'payment', 'queue', 'qrCode']);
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
        $appointment->load(['queue', 'payment', 'medicalRecord']);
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
        ]);
    }

    public function queueProgress(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);
        $appointment->load(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord']);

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
        $activeAppointment = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeAppointment ??= $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status === 'completed');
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
        $search = $request->query('search');
        $doctors = Doctor::when($search, fn ($query) => $query
                ->where('doctor_name', 'like', "%{$search}%")
                ->orWhere('specialization', 'like', "%{$search}%")
                ->orWhere('room', 'like', "%{$search}%"))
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
                'Queue numbers are assigned automatically after successful payment.',
                'Please arrive before your selected same-day time slot.',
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
        $icRules = $request->input('ic_number') === $patient->ic_number
            ? ['required', 'string']
            : ['required', ...ClinicInputRules::myKad()];
        $validated = $request->validate([
            'patient_name' => ['required', ...ClinicInputRules::fullName()],
            'ic_number' => [...$icRules, Rule::unique('patients', 'ic_number')->ignore($patient->id)],
            'phone_number' => ['required', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $patient->phone_number)],
            'email' => ['required', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient->id), Rule::unique('users', 'email')->ignore($patient->user_id)],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ], ClinicInputRules::messages());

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
        $userData = [
            'name' => $validated['patient_name'],
            'email' => $validated['email'],
        ];

        if ($password) {
            $userData['password'] = Hash::make($password);
        }

        $patient->user?->update($userData);

        return back()->with('status', 'Profile updated successfully.');
    }

    private function patient()
    {
        $patient = Auth::user()->patient;

        abort_if(! $patient, 403);

        return $patient;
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

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $filename = 'patient-' . $this->patient()->id . '-' . time() . '.' . $file->extension();
        $file->move($directory, $filename);

        return 'uploads/profiles/' . $filename;
    }

}
