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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class PatientController extends Controller
{
    public function dashboard()
    {
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'medicalRecord'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        $activeAppointment = $appointments->first(fn ($appointment) => ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeQueue = $activeAppointment?->queue;

        return view('patient.dashboard', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'completedCount' => $appointments->where('appointment_status', 'completed')->count(),
            'upcomingCount' => $appointments->whereNotIn('appointment_status', ['completed', 'cancelled'])->count(),
            'outstandingPayment' => $appointments
                ->pluck('payment')
                ->filter(fn ($payment) => $payment && $payment->payment_status !== 'paid')
                ->sum('payment_amount'),
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
        ]);
    }

    public function createAppointment()
    {
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $bookedSlots = Appointment::whereNotNull('active_slot_key')
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get(['appointment_date', 'appointment_time'])
            ->groupBy(fn ($appointment) => $appointment->appointment_date->format('Y-m-d'))
            ->map(fn ($items) => $items->map(fn ($appointment) => \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->values());

        return view('patient.appointments.create', [
            'patient' => $this->patient(),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'symptoms' => ['Fever', 'Cough', 'Sore Throat', 'Headache', 'Muscle Ache', 'Fatigue', 'Nausea', 'Shortness of Breath'],
            'timeSlots' => ['09:00', '09:30', '10:00', '10:30', '11:30', '12:00', '12:30', '15:30', '20:30'],
            'bookedSlots' => $bookedSlots,
        ]);
    }

    public function appointments(Request $request)
    {
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue', 'medicalRecord']);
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
        $validated = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'symptom_details' => ['required', 'array', 'min:1'],
            'symptom_details.*' => ['string', 'max:80'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();

        $activeSlotKey = ClinicCodes::activeSlotKey($validated['appointment_date'], $validated['appointment_time']);
        $slotTaken = Appointment::where('active_slot_key', $activeSlotKey)
            ->exists();

        if ($slotTaken) {
            return back()
                ->withErrors(['appointment_time' => 'This appointment date and time is already booked. Please choose another slot.'])
                ->withInput();
        }

        $appointment = Appointment::create([
            'patient_id' => $this->patient()->id,
            'doctor_id' => $validated['doctor_id'],
            'appointment_date' => $validated['appointment_date'],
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
            'qr_code' => ClinicCodes::uniqueQrCode('BC-PENDING'),
            'room' => $appointment->doctor->room,
        ]);

        return redirect()->route('patient.payment', $appointment);
    }

    public function payment(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
        $appointment->refresh();

        if ($appointment->payment?->payment_status === 'paid') {
            return redirect()->route('patient.queue.activation', $appointment);
        }

        return view('patient.payment', [
            'patient' => $this->patient(),
            'appointment' => $appointment->load(['doctor', 'payment', 'queue']),
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
        ]);
    }

    public function payments(Request $request)
    {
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
                ->with('appointment.doctor')
                ->tap(fn ($query) => $this->applyPaymentSearch($query, $search))
                ->orderBy('payment_date')
                ->orderBy('id')
                ->get(),
            'paidTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment?->payment_status === 'paid')->sum('payment_amount'),
            'pendingTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment && $payment->payment_status !== 'paid')->sum('payment_amount'),
            'search' => $search,
        ]);
    }

    public function pay(Request $request, Appointment $appointment, HostedPaymentGateway $gateway)
    {
        $this->authorizePatientAppointment($appointment);
        app(AppointmentPaymentService::class)->cancelExpiredPendingPayments();
        $appointment->refresh()->load(['payment', 'patient', 'doctor']);

        $request->validate([
            'payment_method' => ['required', Rule::in(['FPX Online Banking'])],
        ]);

        if ($appointment->payment?->payment_status !== 'pending') {
            return redirect()->route('patient.appointments.index')->with('status', 'This payment session is no longer active. Please book a new appointment slot.');
        }

        try {
            $payment = $gateway->createCheckout($appointment->payment);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['payment_method' => 'Unable to open the FPX payment gateway. Please try again in a moment.']);
        }

        return redirect($payment->checkout_url);
    }

    public function queueActivation(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        return view('patient.queue.activation', [
            'patient' => $this->patient(),
            'appointment' => $appointment->load(['doctor', 'payment', 'queue']),
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
        ]);
    }

    public function scanQr(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        if ($appointment->payment?->payment_status !== 'paid') {
            return redirect()->route('patient.payment', $appointment);
        }

        $queue = $appointment->queue;
        $queue->update([
            'queue_number' => $queue->queue_number ?? ClinicCodes::nextQueueNumber(),
            'queue_status' => 'waiting',
            'check_in_time' => now(),
            'room' => $appointment->doctor->room,
        ]);

        $appointment->update(['appointment_status' => 'waiting']);

        return redirect()->route('patient.queue.index');
    }

    public function queueStatus(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        return view('patient.queue.status', [
            'patient' => $this->patient(),
            'appointment' => $appointment->load(['doctor', 'payment', 'queue']),
            'patientsAhead' => ClinicQueue::where('queue_status', 'waiting')
                ->whereNotNull('check_in_time')
                ->where('check_in_time', '<', $appointment->queue?->check_in_time)
                ->count(),
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
        ]);
    }

    public function queue(Request $request)
    {
        $patient = $this->patient();
        $search = $request->query('search');
        $query = $patient->appointments()->with(['doctor', 'payment', 'queue']);
        $this->applyAppointmentSearch($query, $search);
        $appointments = $query->orderBy('appointment_date')->orderBy('appointment_time')->get();
        $activeAppointment = $appointments->first(fn ($appointment) => ! in_array($appointment->appointment_status, ['completed', 'cancelled']));
        $activeQueue = $activeAppointment?->queue;

        return view('patient.queue.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'activeAppointment' => $activeAppointment,
            'activeQueue' => $activeQueue,
            'patientsAhead' => $activeQueue?->check_in_time
                ? ClinicQueue::where('queue_status', 'waiting')
                    ->whereNotNull('check_in_time')
                    ->where('check_in_time', '<', $activeQueue->check_in_time)
                    ->count()
                : 0,
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
            'search' => $search,
        ]);
    }

    public function history()
    {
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
        $search = $request->query('search');
        $doctors = Doctor::when($search, fn ($query) => $query
                ->where('doctor_name', 'like', "%{$search}%")
                ->orWhere('specialization', 'like', "%{$search}%")
                ->orWhere('room', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone_number', 'like', "%{$search}%"))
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
                'Scan the physical clinic QR code after payment to activate your queue number.',
                'Please arrive 15 minutes before your appointment time.',
                'Medication collection is handled at Room 12 after consultation.',
            ],
            'clinicInfo' => [
                'name' => 'Blossom Clinic',
                'phone' => '03-7788 1200',
                'email' => 'hello@blossomclinic.test',
                'address' => 'No. 18, Jalan Blossom, Seksyen 7, 40000 Shah Alam, Selangor',
                'hours' => 'Monday - Saturday, 9:00 AM - 9:00 PM',
            ],
            'mapEmbedUrl' => $this->clinicMapUrl(),
            'search' => $search,
        ]);
    }

    public function profile()
    {
        return view('patient.profile', [
            'patient' => $this->patient(),
        ]);
    }

    public function updateProfile(Request $request)
    {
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
        abort_if($appointment->patient_id !== $this->patient()->id, 403);
    }

    private function applyAppointmentSearch($query, ?string $search): void
    {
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
                    ->orWhere('qr_code', 'like', $like)
                    ->orWhere('room', 'like', $like));
        });
    }

    private function applyPaymentSearch($query, ?string $search): void
    {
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

    private function storeAvatar(Request $request, ?string $currentAvatar): string
    {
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

    private function clinicMapUrl(): string
    {
        $address = 'No. 18, Jalan Blossom, Seksyen 7, 40000 Shah Alam, Selangor';

        if (filled(config('services.google.maps_embed_key'))) {
            return 'https://www.google.com/maps/embed/v1/place?' . http_build_query([
                'key' => config('services.google.maps_embed_key'),
                'q' => $address,
            ]);
        }

        return 'https://www.openstreetmap.org/export/embed.html?bbox=101.5100%2C3.0350%2C101.5600%2C3.0950&layer=mapnik&marker=3.0650%2C101.5350';
    }
}
