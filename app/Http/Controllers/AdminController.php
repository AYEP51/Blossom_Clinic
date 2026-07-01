<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Services\AppointmentPaymentService;
use App\Support\ClinicCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function __construct()
    {
        // Admin protection: only users with admin role can access this controller.
        $this->middleware(function ($request, $next) {
            abort_if($request->user()?->role !== 'admin', 403);

            return $next($request);
        });
    }

    public function dashboard()
    {
        // Admin dashboard: shows income, queue, patient, doctor, and graph summary.
        return view('admin.dashboard', $this->adminSummaryData());
    }

    public function patients(Request $request)
    {
        // Patient account page: searchable patient list sorted by ID ascending.
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);

        return view('admin.patients.index', [
            'patients' => Patient::with('user')
                ->withCount(['appointments', 'medicalRecords'])
                ->when($search, fn ($query) => $query->where(function ($query) use ($search, $idSearch) {
                    $query->when($idSearch, fn ($query) => $query->where('id', $idSearch))
                        ->orWhere('patient_name', 'like', "%{$search}%")
                        ->orWhere('ic_number', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('gender', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhereHas('appointments', fn ($appointment) => $appointment
                            ->where('appointment_status', 'like', "%{$search}%")
                            ->orWhere('appointment_date', 'like', "%{$search}%"));
                }))
                ->orderBy('id')
                ->get(),
            'search' => $search,
        ]);
    }

    public function createPatient()
    {
        // Create patient page: admin form for adding a new patient account.
        return view('admin.patients.create');
    }

    public function storePatient(Request $request)
    {
        // Admin account creation uses the same Gmail/password rules as public registration.
        // Store patient function: creates user login and patient profile in database.
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z][A-Za-z .\'-]*$/'],
            'ic_number' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]{6,30}$/', 'unique:patients,ic_number'],
            'phone_number' => ['required', 'string', 'max:30', 'regex:/^(?:\+?60|0)[0-9 -]{8,15}$/'],
            'email' => ['required', 'string', 'max:255', $this->gmailRule(), 'unique:users,email', 'unique:patients,email'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ], $this->accountValidationMessages());

        $patient = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['patient_name'],
                'email' => $validated['email'],
                'role' => 'patient',
                'password' => Hash::make($validated['password']),
            ]);

            return Patient::create([
                'user_id' => $user->id,
                'patient_name' => $validated['patient_name'],
                'ic_number' => $validated['ic_number'],
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'],
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'address' => $validated['address'] ?? null,
            ]);
        });

        return redirect()->route('admin.patients.show', $patient)->with('status', 'Patient account created successfully.');
    }

    public function showPatient(Patient $patient)
    {
        // Patient detail page: shows selected patient profile, appointments, and records.
        return view('admin.patients.show', [
            'patient' => $patient->load(['user', 'appointments.doctor', 'appointments.payment', 'appointments.queue', 'medicalRecords.doctor']),
        ]);
    }

    public function editPatient(Patient $patient)
    {
        return view('admin.patients.edit', compact('patient'));
    }

    public function updatePatient(Request $request, Patient $patient)
    {
        // Update patient function: saves edited patient account information.
        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:255'],
            'ic_number' => ['required', 'string', 'max:30', Rule::unique('patients', 'ic_number')->ignore($patient->id)],
            'phone_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient->id)],
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $patient->update($validated);
        $patient->user?->update([
            'name' => $validated['patient_name'],
            'email' => $validated['email'],
        ]);

        return redirect()->route('admin.patients.show', $patient)->with('status', 'Patient account updated successfully.');
    }

    public function destroyPatient(Patient $patient)
    {
        // Delete patient function: permanently removes patient account.
        $patient->user?->delete() ?? $patient->delete();

        return redirect()->route('admin.patients.index')->with('status', 'Patient account deleted permanently.');
    }

    public function doctors(Request $request)
    {
        // Doctor account page: searchable doctor list sorted by ID ascending.
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);

        return view('admin.doctors.index', [
            'doctors' => Doctor::with('user')
                ->withCount(['appointments', 'medicalRecords'])
                ->when($search, fn ($query) => $query->where(function ($query) use ($search, $idSearch) {
                    $query->when($idSearch, fn ($query) => $query->where('id', $idSearch))
                        ->orWhere('doctor_name', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->orderBy('id')
                ->get(),
            'search' => $search,
        ]);
    }

    public function createDoctor()
    {
        // Create doctor page: admin form for adding a new doctor account.
        return view('admin.doctors.create');
    }

    public function storeDoctor(Request $request)
    {
        // Admin account creation uses the same Gmail/password rules as public registration.
        // Store doctor function: creates user login and doctor profile in database.
        $validated = $request->validate([
            'doctor_name' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z][A-Za-z .\'-]*$/'],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30', 'regex:/^(?:\+?60|0)[0-9 -]{8,15}$/'],
            'email' => ['required', 'string', 'max:255', $this->gmailRule(), 'unique:users,email', 'unique:doctors,email'],
            'room' => ['required', 'string', 'max:80'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ], $this->accountValidationMessages());

        $doctor = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['doctor_name'],
                'email' => $validated['email'],
                'role' => 'doctor',
                'password' => Hash::make($validated['password']),
            ]);

            return Doctor::create([
                'user_id' => $user->id,
                'doctor_name' => $validated['doctor_name'],
                'specialization' => $validated['specialization'],
                'phone_number' => $validated['phone_number'],
                'email' => $validated['email'],
                'room' => $validated['room'],
            ]);
        });

        return redirect()->route('admin.doctors.show', $doctor)->with('status', 'Doctor account created successfully.');
    }

    public function showDoctor(Doctor $doctor)
    {
        // Doctor detail page: shows doctor profile, workload, records, and income.
        return view('admin.doctors.show', [
            'doctor' => $doctor->load(['user', 'appointments.patient', 'appointments.payment', 'appointments.queue', 'medicalRecords.patient']),
            'incomeTotal' => Payment::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->where('payment_status', 'paid')
                ->sum('payment_amount'),
        ]);
    }

    public function editDoctor(Doctor $doctor)
    {
        return view('admin.doctors.edit', compact('doctor'));
    }

    public function updateDoctor(Request $request, Doctor $doctor)
    {
        // Update doctor function: saves edited doctor account information.
        $validated = $request->validate([
            'doctor_name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor->id)],
            'room' => ['required', 'string', 'max:80'],
        ]);

        $doctor->update($validated);
        $doctor->user?->update([
            'name' => $validated['doctor_name'],
            'email' => $validated['email'],
        ]);

        return redirect()->route('admin.doctors.show', $doctor)->with('status', 'Doctor account updated successfully.');
    }

    public function destroyDoctor(Doctor $doctor)
    {
        // Delete doctor function: permanently removes doctor account.
        $doctor->user?->delete() ?? $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('status', 'Doctor account deleted permanently.');
    }

    public function appointments(Request $request)
    {
        // Appointment management page: groups appointment records by patient ID.
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue', 'medicalRecord'])
            ->when($search, function ($query) use ($search, $idSearch) {
                $query->where(function ($query) use ($search, $idSearch) {
                    $query->where('appointment_status', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhere('symptom_details', 'like', "%{$search}%")
                        ->orWhere('appointment_date', 'like', "%{$search}%")
                        ->orWhere('appointment_time', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($patient) => $patient
                            ->when($idSearch, fn ($patient) => $patient->where('id', $idSearch))
                            ->orWhere('patient_name', 'like', "%{$search}%")
                            ->orWhere('ic_number', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%"))
                        ->orWhereHas('doctor', fn ($doctor) => $doctor
                            ->where('doctor_name', 'like', "%{$search}%")
                            ->orWhere('specialization', 'like', "%{$search}%")
                            ->orWhere('room', 'like', "%{$search}%"))
                        ->orWhereHas('payment', fn ($payment) => $payment->where('payment_method', 'like', "%{$search}%")->orWhere('payment_status', 'like', "%{$search}%")->orWhere('payment_amount', 'like', "%{$search}%"))
                        ->orWhereHas('queue', fn ($queue) => $queue->where('queue_number', 'like', "%{$search}%")->orWhere('queue_status', 'like', "%{$search}%"));
                });
            })
            ->orderBy('patient_id')
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();
        $appointmentRows = $appointments
            ->groupBy('patient_id')
            ->map(function ($items) {
                return [
                    'patient' => $items->first()->patient,
                    'appointments' => $items,
                    'latest' => $items->last(),
                    'dateRange' => $items->first()->appointment_date->format('M d, Y') . ' - ' . $items->last()->appointment_date->format('M d, Y'),
                ];
            })
            ->sortBy(fn ($row) => $row['patient']->id)
            ->values();

        return view('admin.appointments.index', [
            'appointments' => $appointments,
            'appointmentRows' => $appointmentRows,
            'search' => $search,
        ]);
    }

    public function showAppointment(Appointment $appointment)
    {
        // Appointment detail page: shows one appointment with patient, doctor, payment, queue.
        return view('admin.appointments.show', [
            'appointment' => $appointment->load(['patient', 'doctor', 'payment', 'queue', 'medicalRecord']),
        ]);
    }

    public function editAppointment(Appointment $appointment)
    {
        return view('admin.appointments.edit', [
            'appointment' => $appointment->load(['patient', 'doctor']),
            'patients' => Patient::orderBy('patient_name')->get(),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'statuses' => ['payment_required', 'paid', 'waiting', 'in_consultation', 'completed', 'cancelled'],
        ]);
    }

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        // Update appointment function: edits slot, status, symptoms, and doctor assignment.
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'appointment_status' => ['required', Rule::in(['payment_required', 'paid', 'waiting', 'in_consultation', 'completed', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'symptom_details' => ['nullable', 'string'],
        ]);

        $activeSlotKey = ClinicCodes::activeSlotKey($validated['appointment_date'], $validated['appointment_time']);
        $slotTaken = $validated['appointment_status'] !== 'cancelled'
            && Appointment::where('id', '!=', $appointment->id)->where('active_slot_key', $activeSlotKey)->exists();

        if ($slotTaken) {
            return back()
                ->withErrors(['appointment_time' => 'This appointment date and time is already booked. Please choose another slot.'])
                ->withInput();
        }

        $symptoms = collect(explode(',', $validated['symptom_details'] ?? ''))
            ->map(fn ($symptom) => trim($symptom))
            ->filter()
            ->values()
            ->all();

        $appointment->update([
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'],
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'active_slot_key' => $validated['appointment_status'] === 'cancelled' ? null : $activeSlotKey,
            'appointment_status' => $validated['appointment_status'],
            'reason' => $validated['reason'] ?? null,
            'symptom_details' => $symptoms,
        ]);

        $appointment->queue?->update(['room' => $appointment->doctor?->room ?? 'Pending doctor']);

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'Appointment detail updated successfully.');
    }

    public function destroyAppointment(Appointment $appointment)
    {
        // Delete appointment function: permanently removes one appointment record.
        $appointment->delete();

        return redirect()->route('admin.appointments.index')->with('status', 'Appointment detail deleted permanently.');
    }

    public function queue(Request $request)
    {
        // Queue management page: groups queue records by patient and latest queue.
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);
        $queues = ClinicQueue::with(['appointment.patient', 'appointment.doctor', 'appointment.payment'])
            ->when($search, function ($query) use ($search, $idSearch) {
                $query->where(function ($query) use ($search, $idSearch) {
                    $query->where('queue_number', 'like', "%{$search}%")
                        ->orWhere('queue_status', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%")
                        ->orWhere('check_in_time', 'like', "%{$search}%")
                        ->orWhereHas('appointment.patient', fn ($patient) => $patient
                            ->when($idSearch, fn ($patient) => $patient->where('id', $idSearch))
                            ->orWhere('patient_name', 'like', "%{$search}%")
                            ->orWhere('ic_number', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.doctor', fn ($doctor) => $doctor
                            ->when($idSearch, fn ($doctor) => $doctor->where('id', $idSearch))
                            ->orWhere('doctor_name', 'like', "%{$search}%")
                            ->orWhere('specialization', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.payment', fn ($payment) => $payment->where('payment_method', 'like', "%{$search}%")->orWhere('payment_status', 'like', "%{$search}%")->orWhere('payment_amount', 'like', "%{$search}%"));
                });
            })
            ->orderBy('appointment_id')
            ->orderBy('id')
            ->get();
        $queueRows = $queues
            ->groupBy(fn ($queue) => $queue->appointment->patient_id)
            ->map(function ($items) {
                $latestQueue = $items->sortByDesc(fn ($queue) => $queue->check_in_time ?? $queue->created_at)->first();

                return [
                    'patient' => $latestQueue->appointment->patient,
                    'latestQueue' => $latestQueue,
                    'totalQueues' => $items->count(),
                    'completedQueues' => $items->where('queue_status', 'completed')->count(),
                ];
            })
            ->sortBy(fn ($row) => $row['patient']->id)
            ->values();

        return view('admin.queue.index', [
            'queues' => $queues,
            'queueRows' => $queueRows,
            'waitingCount' => $queues->where('queue_status', 'waiting')->count(),
            'calledCount' => $queues->where('queue_status', 'called')->count(),
            'completedCount' => $queues->where('queue_status', 'completed')->count(),
            'search' => $search,
        ]);
    }

    public function editQueue(ClinicQueue $clinicQueue)
    {
        return view('admin.queue.edit', [
            'queue' => $clinicQueue->load(['appointment.patient', 'appointment.doctor']),
            'statuses' => ['pending_payment', 'waiting', 'called', 'in_consultation', 'completed'],
        ]);
    }

    public function updateQueue(Request $request, ClinicQueue $clinicQueue)
    {
        // Update queue function: edits queue number, room, and queue status.
        $validated = $request->validate([
            'queue_number' => ['nullable', 'string', 'max:20'],
            'queue_status' => ['required', Rule::in(['pending_payment', 'waiting', 'called', 'in_consultation', 'completed'])],
            'room' => ['required', 'string', 'max:80'],
        ]);

        $clinicQueue->update($validated);

        return redirect()->route('admin.queue.index')->with('status', 'Queue detail updated successfully.');
    }

    public function destroyQueue(ClinicQueue $clinicQueue)
    {
        // Delete queue function: permanently removes one queue record.
        $clinicQueue->delete();

        return redirect()->route('admin.queue.index')->with('status', 'Queue detail deleted permanently.');
    }

    public function payments(Request $request)
    {
        // Payment record page: shows income totals and searchable payment history.
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);
        $payments = Payment::with(['appointment.patient', 'appointment.doctor', 'appointment.queue'])
            ->when($search, function ($query) use ($search, $idSearch) {
                $query->where(function ($query) use ($search, $idSearch) {
                    $query->where('payment_method', 'like', "%{$search}%")
                        ->orWhere('payment_status', 'like', "%{$search}%")
                        ->orWhere('payment_amount', 'like', "%{$search}%")
                        ->orWhere('payment_date', 'like', "%{$search}%")
                        ->orWhere('gateway_provider', 'like', "%{$search}%")
                        ->orWhere('gateway_reference', 'like', "%{$search}%")
                        ->orWhereHas('appointment.patient', fn ($patient) => $patient
                            ->when($idSearch, fn ($patient) => $patient->where('id', $idSearch))
                            ->orWhere('patient_name', 'like', "%{$search}%")
                            ->orWhere('ic_number', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.doctor', fn ($doctor) => $doctor
                            ->when($idSearch, fn ($doctor) => $doctor->where('id', $idSearch))
                            ->orWhere('doctor_name', 'like', "%{$search}%")
                            ->orWhere('specialization', 'like', "%{$search}%")
                            ->orWhere('room', 'like', "%{$search}%"))
                        ->orWhereHas('appointment', fn ($appointment) => $appointment->where('appointment_date', 'like', "%{$search}%")->orWhere('appointment_time', 'like', "%{$search}%")->orWhere('appointment_status', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.queue', fn ($queue) => $queue->where('queue_number', 'like', "%{$search}%")->orWhere('queue_status', 'like', "%{$search}%"));
                });
            })
            ->orderBy('id')
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'paidTotal' => $payments->where('payment_status', 'paid')->sum('payment_amount'),
            'pendingTotal' => $payments->where('payment_status', 'pending')->sum('payment_amount'),
            'failedTotal' => $payments->where('payment_status', 'failed')->sum('payment_amount'),
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'search' => $search,
        ]);
    }

    public function showPayment(Payment $payment)
    {
        // Payment detail page: shows selected payment with appointment and queue.
        return view('admin.payments.show', [
            'payment' => $payment->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']),
        ]);
    }

    public function editPayment(Payment $payment)
    {
        return view('admin.payments.edit', [
            'payment' => $payment->load(['appointment.patient', 'appointment.doctor']),
            'statuses' => ['pending', 'paid', 'failed', 'refunded', 'cancelled'],
            'methods' => ['FPX Online Banking', 'FPX', 'Cash'],
        ]);
    }

    public function updatePayment(Request $request, Payment $payment)
    {
        // Update payment function: changes payment status and updates appointment queue.
        $validated = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:80'],
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'failed', 'refunded', 'cancelled'])],
            'payment_date' => ['nullable', 'date'],
        ]);

        $payment->update([
            'payment_amount' => $validated['payment_amount'],
            'payment_method' => $validated['payment_method'],
            'payment_status' => $validated['payment_status'],
            'payment_date' => $validated['payment_status'] === 'paid'
                ? ($validated['payment_date'] ?? now())
                : null,
        ]);

        if ($validated['payment_status'] === 'paid') {
            app(AppointmentPaymentService::class)->markPaid($payment->refresh(), $validated['payment_method']);
        } elseif (in_array($validated['payment_status'], ['cancelled', 'failed'])) {
            app(AppointmentPaymentService::class)->cancel($payment->refresh(), $validated['payment_status']);
        }

        return redirect()->route('admin.payments.show', $payment)->with('status', 'Payment record updated successfully.');
    }

    public function destroyPayment(Payment $payment)
    {
        // Delete payment function: permanently removes one payment record.
        $payment->delete();

        return redirect()->route('admin.payments.index')->with('status', 'Payment record deleted permanently.');
    }

    public function reports()
    {
        // Report page: shows clinic income, doctor workload, and completed reports.
        $paidPayments = Payment::where('payment_status', 'paid')
            ->with(['appointment.patient', 'appointment.doctor'])
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'medicalRecord'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        return view('admin.reports.index', [
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'paymentByDoctor' => $paidPayments
                ->groupBy(fn ($payment) => $payment->appointment->doctor?->doctor_name ?? 'Next available doctor')
                ->map(fn ($items) => $items->sum('payment_amount')),
            'patientsHandledByDoctor' => $appointments
                ->where('appointment_status', 'completed')
                ->groupBy(fn ($appointment) => $appointment->doctor?->doctor_name ?? 'Next available doctor')
                ->map(fn ($items) => $items->count()),
            'completedReports' => $appointments->whereNotNull('medicalRecord'),
            'recentPayments' => $paidPayments->take(8),
        ]);
    }

    public function printReports()
    {
        // Print all reports: prepares all completed consultation reports for printing.
        return view('admin.reports.print', [
            'appointments' => Appointment::with(['patient', 'doctor', 'payment', 'medicalRecord'])
                ->whereHas('medicalRecord')
                ->orderBy('appointment_date')
                ->orderBy('appointment_time')
                ->get(),
            'single' => false,
        ]);
    }

    public function printReport(Appointment $appointment)
    {
        // Print one report: prepares a selected consultation report for printing.
        return view('admin.reports.print', [
            'appointments' => collect([$appointment->load(['patient', 'doctor', 'payment', 'medicalRecord'])]),
            'single' => true,
        ]);
    }

    public function downloadReport(Appointment $appointment)
    {
        // Download one report: downloads a selected consultation report file.
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord']);
        abort_if(! $appointment->medicalRecord, 404);

        $filename = 'blossom-report-' . str($appointment->patient->patient_name)->slug() . '-' . $appointment->appointment_date->format('Y-m-d') . '.html';
        $html = view('admin.reports.print', [
            'appointments' => collect([$appointment]),
            'single' => true,
            'download' => true,
        ])->render();

        return response($html)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function profile()
    {
        // Admin profile page: shows admin account and profile settings.
        return view('admin.profile', [
            'admin' => request()->user()->adminProfile,
        ]);
    }

    public function updateProfile(Request $request)
    {
        // Admin profile update: saves admin details, password, and avatar.
        $admin = $request->user()->adminProfile;
        $validated = $request->validate([
            'admin_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admin_profiles', 'email')->ignore($admin->id), Rule::unique('users', 'email')->ignore($admin->user_id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ]);

        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeAvatar($request, $admin->avatar);
        } else {
            unset($validated['avatar']);
        }

        $password = $validated['password'] ?? null;
        unset($validated['current_password'], $validated['password'], $validated['password_confirmation']);

        $admin->update($validated);
        $userData = [
            'name' => $validated['admin_name'],
            'email' => $validated['email'],
        ];

        if ($password) {
            $userData['password'] = Hash::make($password);
        }

        $admin->user?->update($userData);

        return back()->with('status', 'Profile updated successfully.');
    }

    private function adminSummaryData(): array
    {
        // Dashboard summary data: prepares metrics and line graph data for admin dashboard.
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue'])->orderBy('appointment_date')->orderBy('appointment_time')->get();
        $payments = Payment::with('appointment.patient', 'appointment.doctor')->orderBy('payment_date')->orderBy('id')->get();
        $queues = ClinicQueue::with('appointment.patient', 'appointment.doctor')->orderBy('check_in_time')->orderBy('id')->get();
        $dailyGraph = collect(range(6, 0))->map(function ($offset) {
            $day = today()->subDays($offset);
            $paidPayments = Payment::where('payment_status', 'paid')
                ->whereDate('payment_date', $day)
                ->with('appointment')
                ->get();

            return [
                'label' => $day->format('D'),
                'date' => $day->format('M d, Y'),
                'sales' => $paidPayments->count(),
                'profit' => $paidPayments->sum('payment_amount'),
                'patients' => $paidPayments->pluck('appointment.patient_id')->filter()->unique()->count(),
            ];
        });

        return [
            'appointments' => $appointments->take(8),
            'payments' => $payments->take(8),
            'queues' => $queues->take(8),
            'patients' => Patient::orderBy('id')->take(8)->get(),
            'doctors' => Doctor::orderBy('id')->take(8)->get(),
            'paidTotal' => $payments->where('payment_status', 'paid')->sum('payment_amount'),
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'waitingCount' => $queues->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])->count(),
            'completedCount' => $appointments->where('appointment_status', 'completed')->count(),
            'patientCount' => Patient::count(),
            'doctorCount' => Doctor::count(),
            // Dashboard graph data: edit this block to change what the admin chart displays.
            'dailyGraph' => $dailyGraph,
            'graphYear' => today()->year,
            'graphMonth' => today()->format('F'),
            'graphSales' => $dailyGraph->sum('sales'),
            'graphPatients' => $dailyGraph->sum('patients'),
            'graphProfit' => $dailyGraph->sum('profit'),
            'doctorWorkload' => Doctor::withCount(['appointments' => fn ($query) => $query->whereDate('appointment_date', today())])
                ->orderBy('id')
                ->take(6)
                ->get(),
        ];
    }

    private function gmailRule(): string
    {
        // Gmail validation rule: admin-created accounts must use @gmail.com.
        return 'regex:/^[A-Za-z0-9._%+\-]+@gmail\.com$/i';
    }

    private function accountValidationMessages(): array
    {
        return [
            'email.regex' => 'Please insert a Gmail address, for example example@gmail.com.',
            'patient_name.regex' => 'Please insert patient name using alphabet characters only.',
            'doctor_name.regex' => 'Please insert doctor name using alphabet characters only.',
            'phone_number.regex' => 'Please insert phone number using Malaysia format, for example 0123456789.',
            'password.letters' => 'Password must include alphabet letters.',
            'password.numbers' => 'Password must include at least one number.',
            'password.symbols' => 'Password must include at least one symbol, for example @, #, or !.',
        ];
    }

    private function idSearch(?string $search): ?string
    {
        // ID search helper: converts search text like #1 into ID 1.
        $id = ltrim(trim((string) $search), '#');

        return ctype_digit($id) ? $id : null;
    }

    private function storeAvatar(Request $request, ?string $currentAvatar): string
    {
        // Profile picture upload: saves admin avatar in public uploads folder.
        $directory = public_path('uploads/profiles');
        File::ensureDirectoryExists($directory);

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $filename = 'admin-' . request()->user()->id . '-' . time() . '.' . $file->getClientOriginalExtension();
        $file->move($directory, $filename);

        return 'uploads/profiles/' . $filename;
    }
}
