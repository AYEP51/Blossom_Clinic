<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Services\AppointmentPaymentService;
use App\Services\HostedPaymentGateway;
use App\Support\ClinicCodes;
use App\Support\ClinicProfile;
use App\Support\QueueProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        $activeAppointment = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeQueue = $activeAppointment?->queue;
        $journeyAppointment = $activeAppointment ?? $appointments->last(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status === 'completed');
        $journeyProgress = $journeyAppointment ? QueueProgress::build($journeyAppointment) : null;

        return view('patient.dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'journeyAppointment' => $journeyAppointment,
            'journeyProgress' => $journeyProgress,
            'completedCount' => $appointments->where('appointment_status', 'completed')->count(),
            'upcomingCount' => $appointments->whereNotIn('appointment_status', ['completed', 'cancelled'])->count(),
            'outstandingPayment' => $appointments
                ->pluck('payment')
                ->filter(fn ($payment) => $payment && $payment->payment_status === 'pending')
                ->sum('payment_amount'),
            'nowServing' => $this->nowServingQueueNumber(),
        ]);
    }

    public function createAppointment()
    {
        // Booking page: shows today's available time slots and symptoms list.
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $today = today()->toDateString();
        $bookedSlots = Appointment::whereNotNull('active_slot_key')
            ->whereDate('appointment_date', today())
            ->orderBy('appointment_time')
            ->get(['appointment_date', 'appointment_time'])
            ->groupBy(fn ($appointment) => $appointment->appointment_date->format('Y-m-d'))
            ->map(fn ($items) => $items->map(fn ($appointment) => \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->values());

        return view('patient.appointments.create', [
            'patient' => $this->patient(),
            'symptoms' => ['Fever', 'Cough', 'Sore Throat', 'Headache', 'Muscle Ache', 'Fatigue', 'Nausea', 'Shortness of Breath'],
            'timeSlots' => $this->todayTimeSlots(),
            'bookedSlots' => $bookedSlots,
            'today' => $today,
        ]);
    }

    public function appointments(Request $request)
    {
        // My appointment page: lists booking records with Pay or Queue action.
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord']);
        $this->applyAppointmentSearch($query, $search);
        $appointments = $query->orderBy('appointment_date')->orderBy('appointment_time')->get();

        return view('patient.appointments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'upcomingAppointments' => $appointments->whereNotIn('appointment_status', ['completed', 'cancelled']),
            'completedAppointments' => $appointments->where('appointment_status', 'completed'),
            'search' => $search,
        ]);
    }

    public function storeAppointment(Request $request)
    {
        // Appointment booking function: saves today's slot and creates pending payment.
        $today = today()->toDateString();

        $validated = $request->validate([
            'appointment_time' => ['required', 'date_format:H:i', Rule::in($this->todayTimeSlots())],
            'symptom_details' => ['required', 'array', 'min:1'],
            'symptom_details.*' => ['string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $activeSlotKey = ClinicCodes::activeSlotKey($today, $validated['appointment_time']);
        $patientId = $this->patient()->id;
        $appointment = DB::transaction(function () use ($today, $validated, $activeSlotKey, $patientId) {
            if (Appointment::where('active_slot_key', $activeSlotKey)->lockForUpdate()->exists()) {
                return null;
            }

            $appointment = Appointment::create([
                'patient_id' => $patientId,
                'doctor_id' => null,
                'appointment_date' => $today,
                'appointment_time' => $validated['appointment_time'],
                'active_slot_key' => $activeSlotKey,
                'symptom_details' => $validated['symptom_details'],
                'reason' => $validated['reason'] ?? 'Consultation for selected symptoms',
                'appointment_status' => 'payment_required',
            ]);

            $appointment->payment()->create([
                'payment_amount' => 80.00,
                'payment_method' => 'FPX Online Banking',
                'payment_status' => 'pending',
                'expires_at' => now()->addMinutes(15),
            ]);

            $appointment->queue()->create([
                'queue_status' => 'pending_payment',
                'room' => 'Pending doctor',
            ]);

            $appointment->qrCode()->create([
                'patient_id' => $patientId,
                'qr_code' => ClinicCodes::uniqueQrCode('BC'),
                'status' => 'pending_payment',
            ]);

            return $appointment;
        });

        if (! $appointment) {
            return back()
                ->withErrors(['appointment_time' => 'This appointment date and time is already booked. Please choose another slot.'])
                ->withInput();
        }

        return redirect()->route('patient.payment', $appointment);
    }

    public function payment(Appointment $appointment)
    {
        // Patient payment page: shows FPX payment status for this appointment.
        $this->authorizePatientAppointment($appointment);
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
        $appointment->refresh();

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
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        return view('patient.payments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'payments' => Payment::whereHas('appointment', fn ($query) => $query->where('patient_id', $patient->id))
                ->with(['appointment.doctor', 'appointment.queue', 'appointment.patient'])
                ->tap(fn ($query) => $this->applyPaymentSearch($query, $search))
                ->orderBy('payment_date')
                ->orderBy('id')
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

    $request->validate([
        'payment_method' => ['required', Rule::in(['FPX Online Banking'])],
    ]);

    if ($appointment->payment?->payment_status !== 'pending') {
        return redirect()->route('patient.appointments.index')
            ->with('status', 'This payment session is no longer active. Please book a new appointment slot.');
    }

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

        if ($appointment->payment?->payment_status !== 'paid') {
            return redirect()->route('patient.payment', $appointment);
        }

        return redirect()->route('patient.queue.index')
            ->with('status', 'Show your saved booking QR at the clinic camera to receive your queue number.');
    }

    public function scanQr(Appointment $appointment)
    {
        // Browser compatibility route. Clinic hardware checks patients in through
        // the token-protected API after its camera decodes the QR code.
        $this->authorizePatientAppointment($appointment);

        if ($appointment->payment?->payment_status !== 'paid') {
            return redirect()->route('patient.payment', $appointment);
        }

        return redirect()->route('patient.queue.status', $appointment)
            ->with('status', 'Show your booking QR code to the clinic scanner to receive a queue number.');
    }

    public function queueStatus(Appointment $appointment)
    {
        // Queue status page: shows patient queue number and patients ahead.
        $this->authorizePatientAppointment($appointment);
        $appointment->load(['doctor', 'payment', 'queue', 'qrCode']);
        return view('patient.queue.status', [
            'patient' => $this->patient(),
            'appointment' => $appointment,
            'progress' => QueueProgress::build($appointment),
            'nowServing' => $this->nowServingQueueNumber(),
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
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue', 'qrCode', 'medicalRecord']);
        $this->applyAppointmentSearch($query, $search);
        $appointments = $query->orderBy('appointment_date')->orderBy('appointment_time')->get();
        $activeAppointment = $appointments->first(fn ($appointment) => $appointment->appointment_date->isToday()
            && ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeAppointment ??= $appointments->last(fn ($appointment) => $appointment->appointment_date->isToday()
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
                ->orderBy('appointment_date')
                ->orderBy('appointment_time')
                ->get(),
        ]);
    }

    public function report(?MedicalRecord $medicalRecord = null)
    {
        // Patient report page: shows latest or selected medical report.
        $patient = $this->patient();
        $record = $medicalRecord?->exists
            ? $medicalRecord
            : $patient->medicalRecords()->with(['doctor', 'appointment.payment'])->latest('record_date')->first();

        abort_if($record && $record->patient_id !== $patient->id, 404);

        return view('patient.records.report', [
            'patient' => $patient,
            'record' => $record?->load(['doctor', 'appointment.payment', 'appointment.queue']),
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
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('diagnosis', 'like', "%{$search}%")
                            ->orWhere('treatment', 'like', "%{$search}%")
                            ->orWhere('medicine', 'like', "%{$search}%")
                            ->orWhere('notes', 'like', "%{$search}%")
                            ->orWhere('prescription_record', 'like', "%{$search}%")
                            ->orWhere('record_date', 'like', "%{$search}%")
                            ->orWhereHas('doctor', fn ($doctor) => $doctor->where('doctor_name', 'like', "%{$search}%")->orWhere('specialization', 'like', "%{$search}%"))
                            ->orWhereHas('appointment.payment', fn ($payment) => $payment->where('payment_method', 'like', "%{$search}%")->orWhere('payment_status', 'like', "%{$search}%")->orWhere('payment_amount', 'like', "%{$search}%"))
                            ->orWhereHas('appointment.queue', fn ($queue) => $queue->where('queue_number', 'like', "%{$search}%")->orWhere('queue_status', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('record_date')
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
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:255'],
            'ic_number' => ['required', 'string', 'max:30', Rule::unique('patients', 'ic_number')->ignore($patient->id)],
            'phone_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient->id), Rule::unique('users', 'email')->ignore($patient->user_id)],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeAvatar($request, $patient->avatar);
        } else {
            unset($validated['avatar']);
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
        // Appointment search: finds date, symptom, payment, queue, doctor, or status.
        if (! filled($search)) {
            return;
        }

        $like = '%' . trim($search) . '%';
        $query->where(function ($query) use ($like) {
            $query->where('reason', 'like', $like)
                ->orWhere('appointment_status', 'like', $like)
                ->orWhere('symptom_details', 'like', $like)
                ->orWhere('appointment_date', 'like', $like)
                ->orWhere('appointment_time', 'like', $like)
                ->orWhere('active_slot_key', 'like', $like)
                ->orWhereHas('doctor', fn ($doctor) => $doctor
                    ->where('doctor_name', 'like', $like)
                    ->orWhere('specialization', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('room', 'like', $like))
                ->orWhereHas('payment', fn ($payment) => $payment
                    ->where('payment_method', 'like', $like)
                    ->orWhere('payment_status', 'like', $like)
                    ->orWhere('payment_amount', 'like', $like)
                    ->orWhere('payment_date', 'like', $like)
                    ->orWhere('gateway_provider', 'like', $like)
                    ->orWhere('gateway_reference', 'like', $like))
                ->orWhereHas('queue', fn ($queue) => $queue
                    ->where('queue_number', 'like', $like)
                    ->orWhere('queue_status', 'like', $like)
                    ->orWhere('room', 'like', $like))
                ->orWhereHas('qrCode', fn ($qrCode) => $qrCode->where('qr_code', 'like', $like));
        });
    }

    private function applyPaymentSearch($query, ?string $search): void
    {
        // Payment search: finds method, amount, status, date, reference, or queue.
        if (! filled($search)) {
            return;
        }

        $like = '%' . trim($search) . '%';
        $query->where(function ($query) use ($like) {
            $query->where('payment_method', 'like', $like)
                ->orWhere('payment_status', 'like', $like)
                ->orWhere('payment_amount', 'like', $like)
                ->orWhere('payment_date', 'like', $like)
                ->orWhere('gateway_provider', 'like', $like)
                ->orWhere('gateway_reference', 'like', $like)
                ->orWhereHas('appointment', fn ($appointment) => $appointment
                    ->where('appointment_status', 'like', $like)
                    ->orWhere('appointment_date', 'like', $like)
                    ->orWhere('appointment_time', 'like', $like)
                    ->orWhere('reason', 'like', $like))
                ->orWhereHas('appointment.doctor', fn ($doctor) => $doctor
                    ->where('doctor_name', 'like', $like)
                    ->orWhere('specialization', 'like', $like)
                    ->orWhere('room', 'like', $like));
        });
    }

    private function todayTimeSlots(): array
    {
        // Time slot setting: edit here to change same-day booking times.
        return ['09:00', '09:30', '10:00', '10:30', '11:30', '12:00', '12:30', '15:30', '20:30'];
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
        $filename = 'patient-' . $this->patient()->id . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return 'uploads/profiles/' . $filename;
    }

}
