<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentScreening;
use App\Models\ClinicExpense;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Services\AppointmentPaymentService;
use App\Services\ClinicNoShowService;
use App\Services\ClinicalReportPdfService;
use App\Support\ClinicCodes;
use App\Support\ClinicHours;
use App\Support\ClinicInputRules;
use App\Support\ScreeningEditor;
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
        app(ClinicNoShowService::class)->expireDue();
        return view('admin.dashboard', $this->adminSummaryData());
    }

    public function flowSnapshot()
    {
        app(ClinicNoShowService::class)->expireDue();
        $today = today();
        $todayQueues = ClinicQueue::whereHas('appointment', fn ($query) => $query->whereDate('appointment_date', $today));
        $consulting = (clone $todayQueues)->whereIn('queue_status', ['called', 'in_consultation'])
            ->with(['appointment.patient', 'appointment.doctor'])
            ->orderBy('called_at')->get();

        return response()->json([
            'consulted' => Appointment::whereDate('appointment_date', $today)->whereHas('medicalRecord')->count(),
            'waiting' => (clone $todayQueues)->where('queue_status', 'waiting')->count(),
            'consulting' => $consulting->map(fn ($queue) => [
                'number' => $queue->queue_number ?? 'Queue pending',
                'patient' => $queue->appointment?->patient?->patient_name ?? 'Patient unavailable',
                'doctor' => $queue->appointment?->doctor?->doctor_name ?? 'Doctor pending',
                'room' => $queue->room ?? 'Room pending',
            ])->values(),
        ]);
    }

    public function patients(Request $request)
    {
        // Patient account page: searchable patient list with visit counts, reports, and total paid revenue.
        $search = trim((string) $request->query('search'));
        $patients = Patient::with(['user', 'appointments.payment'])
            ->withCount(['appointments', 'medicalRecords'])
            ->tap(fn ($q) => \App\Support\ClinicSearch::apply($q, $search))
            ->when($request->query('sort') === 'name', fn ($q) => $q->orderBy('patient_name'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->map(function (Patient $patient) {
                $patient->total_paid = round((float) $patient->appointments->sum(fn ($a) => $a->payment?->payment_status === 'paid' ? (float) $a->payment->payment_amount : 0), 2);
                $patient->latest_visit_date = $patient->appointments->max('appointment_date');
                return $patient;
            });

        return view('admin.patients.index', [
            'patients' => $patients,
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
            'patient_name' => ['required', ...ClinicInputRules::fullName()],
            'ic_number' => ['required', ...ClinicInputRules::myKad(), 'unique:patients,ic_number'],
            'phone_number' => ['required', ...ClinicInputRules::phone()],
            'email' => ['required', 'string', 'max:255', $this->gmailRule(), 'unique:users,email', 'unique:patients,email'],
            'gender' => ['required', Rule::in(['Male', 'Female', 'Other'])],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'confirmed', ClinicInputRules::password()],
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
        // Update patient function: saves edited patient account information. Admins cannot change patient passwords.
        if ($request->filled('password') || $request->filled('password_confirmation')) {
            abort(403, 'Admin cannot edit or change a patient password.');
        }
        if (is_string($request->input('email'))) {
            $request->merge(['email' => \Illuminate\Support\Str::lower(trim($request->input('email')))]);
        }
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
        ], ClinicInputRules::messages());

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
        // Doctor account page: searchable doctor list with A/B visit split and total revenue generated.
        $search = trim((string) $request->query('search'));
        $doctors = Doctor::with(['user', 'appointments.payment'])
            ->withCount(['appointments', 'medicalRecords'])
            ->tap(fn ($q) => \App\Support\ClinicSearch::apply($q, $search))
            ->when($request->query('sort') === 'name', fn ($q) => $q->orderBy('doctor_name'))
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get()
            ->map(function (Doctor $doctor) {
                $nonCancelled = $doctor->appointments->where('appointment_status', '!=', 'cancelled');
                $doctor->outpatient_count = $nonCancelled->filter(fn ($a) => ($a->service_type ?? 'outpatient') !== 'medical_checkup')->count();
                $doctor->checkup_count = $nonCancelled->where('service_type', 'medical_checkup')->count();
                $doctor->total_paid = round((float) $doctor->appointments->sum(fn ($a) => $a->payment?->payment_status === 'paid' ? (float) $a->payment->payment_amount : 0), 2);
                return $doctor;
            });

        return view('admin.doctors.index', [
            'doctors' => $doctors,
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
            'doctor_name' => ['required', ...ClinicInputRules::fullName()],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', ...ClinicInputRules::phone()],
            'email' => ['required', 'string', 'max:255', $this->gmailRule(), 'unique:users,email', 'unique:doctors,email'],
            'room' => ['required', 'string', 'max:80'],
            'password' => ['required', 'confirmed', ClinicInputRules::password()],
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
        if ($request->filled('password') || $request->filled('password_confirmation')) {
            abort(403, 'Admin cannot edit or change a doctor password.');
        }

        // Update doctor function: saves edited doctor account information.
        if (is_string($request->input('email'))) {
            $request->merge(['email' => \Illuminate\Support\Str::lower(trim($request->input('email')))]);
        }
        $validated = $request->validate([
            'doctor_name' => ['required', ...ClinicInputRules::fullName()],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $doctor->phone_number)],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor->id), Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'room' => ['required', 'string', 'max:80'],
        ], ClinicInputRules::messages());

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
        // Appointment management page: groups appointment records by patient ID with visit type and 2-hour slot filtering.
        app(ClinicNoShowService::class)->expireDue();
        $search = trim((string) $request->query('search'));
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;
        $slotWindow = array_key_exists((string) $request->query('slot_window'), ClinicHours::SLOT_WINDOWS)
            ? $request->query('slot_window')
            : null;
        $idSearch = $this->idSearch($search);
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue', 'qrCode', 'medicalRecord', 'screening'])
            ->when($request->filled('status'), fn ($q) => $q->where('appointment_status', $request->query('status')))
            ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType))
            ->tap(fn ($q) => \App\Support\ClinicSearch::apply($q, $search))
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
                    'latest' => $items->first(),
                    'dateRange' => $items->last()->appointment_date->format('M d, Y') . ' - ' . $items->first()->appointment_date->format('M d, Y'),
                ];
            })
            ->sortByDesc(fn ($row) => ($row['latest']->appointment_date->format('Y-m-d') . ' ' . $row['latest']->appointment_time->format('H:i:s')))
            ->values();

        return view('admin.appointments.index', [
            'appointments' => $appointments,
            'appointmentRows' => $appointmentRows,
            'search' => $search,
            'serviceType' => $serviceType,
            'slotWindow' => $slotWindow,
            'slotWindows' => ClinicHours::slotWindowSummary(today()->toDateString()),
        ]);
    }

    public function showAppointment(Appointment $appointment)
    {
        // Appointment detail page: shows one appointment with patient, doctor, payment, queue, and screening.
        return view('admin.appointments.show', [
            'appointment' => $appointment->load(['patient', 'doctor', 'payment', 'queue', 'medicalRecord', 'screening.recorder']),
        ]);
    }

    public function editAppointment(Appointment $appointment)
    {
        return view('admin.appointments.edit', [
            'appointment' => $appointment->load(['patient', 'doctor']),
            'patients' => Patient::orderBy('patient_name')->get(),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'statuses' => ['payment_required', 'awaiting_qr_scan', 'paid', 'waiting', 'in_consultation', 'completed', 'cancelled'],
            'slotWindows' => ClinicHours::slotWindows(),
            'selectedSlotWindow' => $appointment->resolvedSlotWindow(),
        ]);
    }

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        // Update appointment function: edits service type, independent 2-hour slot window (max 10 patients), status, symptoms, and doctor assignment.
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'service_type' => ['nullable', Rule::in(['outpatient', 'medical_checkup'])],
            'slot_window' => ['nullable', Rule::in(array_keys(ClinicHours::SLOT_WINDOWS))],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['nullable', 'date_format:H:i'],
            'appointment_status' => ['required', Rule::in(['payment_required', 'awaiting_qr_scan', 'paid', 'waiting', 'in_consultation', 'completed', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'symptom_details' => ['nullable', 'string'],
        ]);

        $fallbackTime = \Carbon\Carbon::parse($appointment->appointment_time)->format('H:i');
        $slotWindow = $validated['slot_window']
            ?? ClinicHours::windowForTime($validated['appointment_time'] ?? $fallbackTime);

        if (! $slotWindow || ! isset(ClinicHours::SLOT_WINDOWS[$slotWindow])) {
            return back()
                ->withErrors(['slot_window' => 'Please select a valid 2-hour clinic slot window between 8:00 AM and 10:00 PM.'])
                ->withInput();
        }

        $appointmentTime = ! empty($validated['slot_window'])
            ? ClinicHours::SLOT_WINDOWS[$slotWindow]['start']
            : ($validated['appointment_time'] ?? ClinicHours::SLOT_WINDOWS[$slotWindow]['start']);

        if ($validated['appointment_status'] !== 'cancelled') {
            $bookedInWindow = Appointment::query()
                ->where('id', '!=', $appointment->id)
                ->whereDate('appointment_date', $validated['appointment_date'])
                ->where('appointment_status', '!=', 'cancelled')
                ->get(['slot_window', 'appointment_time'])
                ->filter(fn ($row) => ($row->slot_window ?: ClinicHours::windowForTime(\Carbon\Carbon::parse($row->appointment_time)->format('H:i'))) === $slotWindow)
                ->count();

            if ($bookedInWindow >= ClinicHours::SLOT_CAPACITY) {
                return back()
                    ->withErrors(['slot_window' => 'This 2-hour slot window is already full (10/10 patients). Please choose another window.'])
                    ->withInput();
            }
        }

        $symptoms = collect(explode(',', $validated['symptom_details'] ?? ''))
            ->map(fn ($symptom) => trim($symptom))
            ->filter()
            ->values()
            ->all();

        $newServiceType = $validated['service_type'] ?? ($appointment->service_type ?? 'outpatient');
        $appointment->update([
            'patient_id' => $validated['patient_id'],
            'doctor_id' => $validated['doctor_id'],
            'service_type' => $newServiceType,
            'slot_window' => $slotWindow,
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $appointmentTime,
            'active_slot_key' => null,
            'appointment_status' => $validated['appointment_status'],
            'reason' => $validated['reason'] ?? null,
            'symptom_details' => $symptoms,
        ]);

        if ($validated['appointment_status'] === 'cancelled') {
            $appointment->queue?->update([
                'queue_number' => null,
                'queue_status' => 'pending_payment',
                'check_in_time' => null,
                'called_at' => null,
                'completed_at' => null,
            ]);
        } elseif ($appointment->queue && $appointment->queue->queue_number) {
            $normalizedQueue = ClinicCodes::formatQueueNumber($appointment->queue->queue_number, $newServiceType);
            if ($normalizedQueue !== $appointment->queue->queue_number) {
                $appointment->queue->update(['queue_number' => $normalizedQueue]);
            }
        }

        $qrUpdates = ['patient_id' => $validated['patient_id']];
        if ($validated['appointment_status'] === 'cancelled') {
            $qrUpdates += ['status' => 'revoked', 'revoked_at' => now()];
        } elseif (in_array($validated['appointment_status'], ['waiting', 'in_consultation', 'completed'], true)) {
            $qrUpdates += [
                'status' => 'checked_in',
                'scanned_at' => $appointment->queue?->check_in_time ?? now(),
                'revoked_at' => null,
            ];
        } elseif (in_array($validated['appointment_status'], ['awaiting_qr_scan', 'paid'], true)
            && $appointment->payment?->payment_status === 'paid') {
            $qrUpdates += ['status' => 'active', 'revoked_at' => null];
        } elseif ($validated['appointment_status'] === 'payment_required') {
            $qrUpdates += ['status' => 'pending_payment', 'revoked_at' => null];
        }
        $appointment->qrCode?->update($qrUpdates);

        $appointment->queue?->update(['room' => $appointment->doctor?->room ?? 'Pending doctor']);

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'Appointment detail updated successfully.');
    }

    public function updateScreening(Request $request, Appointment $appointment)
    {
        ScreeningEditor::saveFromRequest($request, $appointment);

        return back()->with('status', 'Vital signs & clinical screening updated and recalculated.');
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
        app(ClinicNoShowService::class)->expireDue();
        $search = trim((string) $request->query('search'));
        $idSearch = $this->idSearch($search);
        $queues = ClinicQueue::with(['appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.qrCode'])
            ->when($request->filled('status'), fn ($q) => $q->where('queue_status', $request->query('status')))
            ->tap(fn ($q) => \App\Support\ClinicSearch::apply($q, $search))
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
            ->sortByDesc(fn ($row) => $row['latestQueue']->check_in_time ?? $row['latestQueue']->created_at)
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

    public function showQueue(ClinicQueue $clinicQueue)
    {
        return view('admin.queue.show', [
            'queue' => $clinicQueue->load(['appointment.patient', 'appointment.doctor', 'appointment.payment', 'appointment.screening']),
        ]);
    }

    public function editQueue(ClinicQueue $clinicQueue)
    {
        return view('admin.queue.edit', [
            'queue' => $clinicQueue->load(['appointment.patient', 'appointment.doctor']),
            'statuses' => ['pending_payment', 'awaiting_scan', 'waiting', 'called', 'in_consultation', 'completed'],
        ]);
    }

    public function updateQueue(Request $request, ClinicQueue $clinicQueue)
    {
        // Update queue function: edits queue number, room, and queue status.
        $validated = $request->validate([
            'queue_number' => ['nullable', 'string', 'max:20'],
            'queue_status' => ['required', Rule::in(['pending_payment', 'awaiting_scan', 'waiting', 'called', 'in_consultation', 'completed'])],
            'room' => ['required', 'string', 'max:80'],
        ]);

        DB::transaction(function () use ($clinicQueue, $validated) {
            $queue = ClinicQueue::with('appointment')->whereKey($clinicQueue->id)->lockForUpdate()->firstOrFail();
            $serviceType = $queue->appointment?->service_type ?? 'outpatient';
            $status = $validated['queue_status'];
            $checkedIn = in_array($status, ['waiting', 'called', 'in_consultation', 'completed'], true);
            $queueNumber = $checkedIn
                ? ($validated['queue_number']
                    ? ClinicCodes::formatQueueNumber($validated['queue_number'], $serviceType)
                    : ($queue->queue_number
                        ? ClinicCodes::formatQueueNumber($queue->queue_number, $serviceType)
                        : ClinicCodes::nextQueueNumber($serviceType)))
                : null;
            $checkInTime = $checkedIn ? ($queue->check_in_time ?? now()) : null;
            $calledAt = in_array($status, ['called', 'in_consultation', 'completed'], true)
                ? ($queue->called_at ?? now())
                : null;
            $completedAt = $status === 'completed' ? ($queue->completed_at ?? now()) : null;

            $queue->update([
                'queue_number' => $queueNumber,
                'queue_status' => $status,
                'room' => $validated['room'],
                'check_in_time' => $checkInTime,
                'called_at' => $calledAt,
                'completed_at' => $completedAt,
            ]);

            $appointmentStatus = match ($status) {
                'pending_payment' => 'payment_required',
                'awaiting_scan' => 'awaiting_qr_scan',
                'waiting' => 'waiting',
                'called', 'in_consultation' => 'in_consultation',
                'completed' => 'completed',
            };
            $queue->appointment?->update(['appointment_status' => $appointmentStatus]);

            $queue->appointment?->qrCode?->update([
                'status' => $checkedIn ? 'checked_in' : ($status === 'awaiting_scan' ? 'active' : 'pending_payment'),
                'scanned_at' => $checkedIn ? $checkInTime : null,
                'revoked_at' => null,
            ]);
        });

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
        // Payment record page: shows period revenue, expenses, net profit/loss, and searchable payment history.
        return view('admin.payments.index', $this->buildPaymentReportData($request));
    }

    public function printPayments(Request $request)
    {
        // Printable payment & profit report for the selected date range/month with expense ledger & patient details.
        return view('admin.payments.print', $this->buildPaymentReportData($request));
    }

    public function exportPaymentsCsv(Request $request)
    {
        $data = $this->buildPaymentReportData($request);
        $filename = 'blossom-payments-' . today()->format('Y-m-d') . '.csv';
        $headers = [
            'Payment ID', 'Appointment ID', 'Patient ID', 'Patient Name', 'IC Number', 'Phone',
            'Queue', 'Visit Type', 'Doctor', 'Visit Date', 'Slot', 'Appointment Status',
            'Paid Date', 'Bank / Method', 'Gateway Reference', 'Payment Status', 'Amount (RM)',
        ];
        $rows = $data['payments']->map(fn (Payment $p) => [
            $p->id,
            $p->appointment_id,
            $p->appointment?->patient_id ?? '',
            $p->appointment?->patient?->patient_name ?? '',
            $p->appointment?->patient?->ic_number ?? '',
            $p->appointment?->patient?->phone_number ?? '',
            $p->appointment?->queue?->queue_number ?? '',
            $p->appointment?->isMedicalCheckup() ? 'Medical Checkup (B)' : 'Outpatient (A)',
            $p->appointment?->doctor?->doctor_name ?? '',
            $p->appointment?->appointment_date?->format('Y-m-d') ?? '',
            $p->appointment?->slotWindowLabel() ?? '',
            $p->appointment?->appointment_status ?? '',
            $p->payment_date?->format('Y-m-d H:i') ?? '',
            $p->payment_method ?? '',
            $p->gateway_reference ?? '',
            strtoupper((string) $p->payment_status),
            number_format((float) $p->payment_amount, 2, '.', ''),
        ]);

        return $this->streamCsvDownload($filename, $headers, $rows);
    }

    private function csvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $text;
        }
        return $text;
    }

    private function streamCsvDownload(string $filename, array $headers, iterable $rows)
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, array_map(fn ($h) => $this->csvCell($h), $headers));
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => $this->csvCell($v), $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function buildPaymentReportData(Request $request): array
    {
        $search = trim((string) $request->query('search'));
        $statusFilter = trim((string) $request->query('status'));
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : '';
        $appointmentStatus = trim((string) $request->query('appointment_status'));
        $methodFilter = trim((string) $request->query('payment_method'));
        $doctorFilter = trim((string) $request->query('doctor_id'));
        $selectedMonth = trim((string) $request->query('month'));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) && ! $dateFrom && ! $dateTo) {
            $m = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth);
            $dateFrom = $m->copy()->startOfMonth()->toDateString();
            $dateTo = $m->copy()->endOfMonth()->toDateString();
        }

        $payments = Payment::with(['appointment.patient', 'appointment.doctor', 'appointment.queue'])
            ->when($statusFilter !== '', fn ($q) => $q->where('payment_status', $statusFilter))
            ->when($methodFilter !== '', fn ($q) => $q->where('payment_method', $methodFilter))
            ->when($serviceType !== '', fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('service_type', $serviceType)))
            ->when($appointmentStatus !== '', fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('appointment_status', $appointmentStatus)))
            ->when($doctorFilter !== '' && ctype_digit($doctorFilter), fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('doctor_id', (int) $doctorFilter)))
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if ($dateFrom || $dateTo) {
            $payments = $payments->filter(function (Payment $p) use ($dateFrom, $dateTo) {
                $d = ($p->payment_date ?? $p->appointment?->appointment_date ?? $p->created_at)?->toDateString();
                if (! $d) {
                    return false;
                }
                if ($dateFrom && $d < $dateFrom) {
                    return false;
                }
                if ($dateTo && $d > $dateTo) {
                    return false;
                }
                return true;
            })->values();
        }

        if ($search !== '') {
            $tokens = preg_split('/\s+/', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $payments = $payments->filter(function (Payment $p) use ($tokens) {
                $appt = $p->appointment;
                $pt = $appt?->patient;
                $doc = $appt?->doctor;
                $haystack = mb_strtolower(implode(' ', array_filter([
                    '#' . $p->id, $p->id,
                    '#' . $p->appointment_id, $p->appointment_id,
                    $pt ? '#' . $pt->id : '', $pt?->id,
                    $pt?->patient_name, $pt?->ic_number, $pt?->phone_number, $pt?->email,
                    $appt?->queue?->queue_number, $appt?->queue?->queue_status,
                    $doc?->doctor_name, $doc?->room,
                    $p->payment_method, $p->gateway_provider, $p->gateway_reference,
                    $p->payment_status, number_format((float) $p->payment_amount, 2, '.', ''),
                    $appt?->appointment_status, $appt?->service_type, $appt?->serviceTypeLabel(),
                    $appt?->isMedicalCheckup() ? 'medical checkup checkup b' : 'outpatient a',
                    $appt?->appointment_date?->format('Y-m-d'),
                    $appt?->appointment_date?->format('d/m/Y'),
                    $appt?->appointment_date?->format('d M Y'),
                    $p->payment_date?->format('Y-m-d'),
                    $p->payment_date?->format('d/m/Y'),
                    $p->payment_date?->format('d M Y'),
                    $appt?->slotWindowLabel(),
                ])));
                foreach ($tokens as $tok) {
                    if (strpos($haystack, $tok) === false) {
                        return false;
                    }
                }
                return true;
            })->values();
        }

        $periodExpenses = ClinicExpense::with('recordedBy:id,name')
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $paidPayments = $payments->where('payment_status', 'paid');
        $paidTotal = round((float) $paidPayments->sum('payment_amount'), 2);
        $pendingTotal = round((float) $payments->where('payment_status', 'pending')->sum('payment_amount'), 2);
        $failedTotal = round((float) $payments->where('payment_status', 'failed')->sum('payment_amount'), 2);
        $cancelledTotal = round((float) $payments->where('payment_status', 'cancelled')->sum('payment_amount'), 2);
        $refundedTotal = round((float) $payments->where('payment_status', 'refunded')->sum('payment_amount'), 2);
        $periodExpensesTotal = round((float) $periodExpenses->sum('amount'), 2);
        $periodNetProfit = round($paidTotal - $periodExpensesTotal, 2);
        $periodMarginPct = $paidTotal > 0 ? round(($periodNetProfit / $paidTotal) * 100, 1) : null;

        $uniquePatientCount = $payments->pluck('appointment.patient_id')->filter()->unique()->count();
        $outpatientPaidTotal = round((float) $paidPayments
            ->filter(fn ($p) => ($p->appointment?->service_type ?? 'outpatient') !== 'medical_checkup')
            ->sum('payment_amount'), 2);
        $checkupPaidTotal = round((float) $paidPayments
            ->filter(fn ($p) => $p->appointment?->service_type === 'medical_checkup')
            ->sum('payment_amount'), 2);

        $paymentMethodSummary = $paidPayments
            ->groupBy(fn ($p) => $p->payment_method ?: 'FPX Online Banking')
            ->map(fn ($items, $method) => [
                'method' => $method,
                'count' => $items->count(),
                'amount' => round((float) $items->sum('payment_amount'), 2),
            ])
            ->sortByDesc('amount')
            ->values();

        $availableMethods = Payment::whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method')
            ->filter()
            ->values();

        return [
            'payments' => $payments,
            'paidTotal' => $paidTotal,
            'pendingTotal' => $pendingTotal,
            'failedTotal' => $failedTotal,
            'cancelledTotal' => $cancelledTotal,
            'refundedTotal' => $refundedTotal,
            'periodExpenses' => $periodExpenses,
            'periodExpensesTotal' => $periodExpensesTotal,
            'periodNetProfit' => $periodNetProfit,
            'periodMarginPct' => $periodMarginPct,
            'uniquePatientCount' => $uniquePatientCount,
            'outpatientPaidTotal' => $outpatientPaidTotal,
            'checkupPaidTotal' => $checkupPaidTotal,
            'paymentMethodSummary' => $paymentMethodSummary,
            'availableMethods' => $availableMethods,
            'doctorsList' => Doctor::orderBy('doctor_name')->get(['id', 'doctor_name', 'room']),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedMonth' => $selectedMonth,
            'statusFilter' => $statusFilter,
            'serviceType' => $serviceType,
            'appointmentStatus' => $appointmentStatus,
            'methodFilter' => $methodFilter,
            'doctorFilter' => $doctorFilter,
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'search' => $search,
        ];
    }

    public function expenses(Request $request)
    {
        return view('admin.expenses.index', $this->buildExpenseLedgerData($request));
    }

    public function printExpenses(Request $request)
    {
        return view('admin.expenses.print', $this->buildExpenseLedgerData($request));
    }

    public function exportExpensesCsv(Request $request)
    {
        $data = $this->buildExpenseLedgerData($request);
        $filename = 'blossom-expenses-ledger-' . today()->format('Y-m-d') . '.csv';
        $headers = [
            'Type', 'Ref ID', 'Date', 'Category / Method', 'Title / Patient & Queue',
            'Details / Notes / Gateway Ref', 'Recorded By / Doctor', 'Status', 'Amount (RM)',
        ];
        $rows = [];
        foreach ($data['allMatchingExpenses'] as $exp) {
            $rows[] = [
                'EXPENSE',
                'EXP-' . $exp->id,
                $exp->expense_date->format('Y-m-d'),
                $exp->category,
                $exp->title,
                $exp->notes ?? '',
                $exp->recordedBy?->name ?? 'Clinic admin',
                'RECORDED',
                '-' . number_format((float) $exp->amount, 2, '.', ''),
            ];
        }
        foreach ($data['linkedPayments'] as $p) {
            $rows[] = [
                'PAYMENT',
                'PAY-' . $p->id . ' / APT-' . $p->appointment_id,
                ($p->payment_date ?? $p->appointment?->appointment_date)?->format('Y-m-d') ?? '',
                $p->payment_method ?? '',
                trim(($p->appointment?->patient?->patient_name ?? 'Patient') . ' ' . ($p->appointment?->queue?->queue_number ?? '')),
                trim(($p->gateway_reference ?? '') . ' ' . ($p->appointment?->patient?->ic_number ?? '')),
                $p->appointment?->doctor?->doctor_name ?? '',
                strtoupper((string) $p->payment_status),
                number_format((float) $p->payment_amount, 2, '.', ''),
            ];
        }

        return $this->streamCsvDownload($filename, $headers, $rows);
    }

    private function buildExpenseLedgerData(Request $request): array
    {
        $search = trim((string) $request->query('search'));
        $selectedCategory = trim((string) $request->query('category'));
        $paymentStatus = trim((string) $request->query('payment_status'));
        $selectedMonth = trim((string) $request->query('month'));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) && ! $dateFrom && ! $dateTo) {
            $m = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth);
            $dateFrom = $m->copy()->startOfMonth()->toDateString();
            $dateTo = $m->copy()->endOfMonth()->toDateString();
        }

        $editExpense = null;
        if ($request->filled('edit')) {
            $editId = \App\Support\RouteIdCipher::decode('clinic_expenses', (string) $request->query('edit'));
            $editExpense = $editId !== null ? ClinicExpense::find($editId) : null;
        }

        $baseExpenses = ClinicExpense::with('recordedBy:id,name')
            ->when($selectedCategory !== '', fn ($q) => $q->where('category', $selectedCategory))
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();

        $allMatchingExpenses = $baseExpenses;
        if ($search !== '') {
            $tokens = preg_split('/\s+/', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $allMatchingExpenses = $baseExpenses->filter(function (ClinicExpense $e) use ($tokens) {
                $haystack = mb_strtolower(implode(' ', array_filter([
                    '#' . $e->id, $e->id, 'exp-' . $e->id,
                    $e->title, $e->category, $e->notes ?? '',
                    $e->recordedBy?->name ?? 'clinic admin',
                    number_format((float) $e->amount, 2, '.', ''),
                    $e->expense_date->format('Y-m-d'),
                    $e->expense_date->format('d/m/Y'),
                    $e->expense_date->format('d M Y'),
                    $e->expense_date->format('F Y'),
                ])));
                foreach ($tokens as $tok) {
                    if (strpos($haystack, $tok) === false) {
                        return false;
                    }
                }
                return true;
            })->values();
        }

        // Load linked patient payments & gateway references for the same period + payment status + search.
        $linkedPayments = Payment::with(['appointment.patient', 'appointment.doctor', 'appointment.queue'])
            ->when($paymentStatus !== '', fn ($q) => $q->where('payment_status', $paymentStatus))
            ->orderByDesc('payment_date')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        if ($dateFrom || $dateTo) {
            $linkedPayments = $linkedPayments->filter(function (Payment $p) use ($dateFrom, $dateTo) {
                $d = ($p->payment_date ?? $p->appointment?->appointment_date ?? $p->created_at)?->toDateString();
                if (! $d) {
                    return false;
                }
                if ($dateFrom && $d < $dateFrom) {
                    return false;
                }
                if ($dateTo && $d > $dateTo) {
                    return false;
                }
                return true;
            })->values();
        }

        if ($search !== '') {
            $tokens = preg_split('/\s+/', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $linkedPayments = $linkedPayments->filter(function (Payment $p) use ($tokens) {
                $appt = $p->appointment;
                $pt = $appt?->patient;
                $haystack = mb_strtolower(implode(' ', array_filter([
                    '#' . $p->id, $p->id, 'pay-' . $p->id,
                    '#' . $p->appointment_id, $p->appointment_id, 'apt-' . $p->appointment_id,
                    $pt ? '#' . $pt->id : '', $pt?->id,
                    $pt?->patient_name, $pt?->ic_number, $pt?->phone_number,
                    $appt?->queue?->queue_number, $appt?->doctor?->doctor_name,
                    $p->payment_method, $p->gateway_reference, $p->payment_status,
                    $appt?->serviceTypeLabel(), $appt?->appointment_status,
                    number_format((float) $p->payment_amount, 2, '.', ''),
                    $appt?->appointment_date?->format('Y-m-d'),
                    $appt?->appointment_date?->format('d/m/Y'),
                    $appt?->appointment_date?->format('d M Y'),
                    $p->payment_date?->format('Y-m-d'),
                    $p->payment_date?->format('d/m/Y'),
                    $p->payment_date?->format('d M Y'),
                ])));
                foreach ($tokens as $tok) {
                    if (strpos($haystack, $tok) === false) {
                        return false;
                    }
                }
                return true;
            })->values();
        }

        // Load all paid payments for monthly & yearly revenue vs expense profit calculation (portable PHP grouping).
        $allPaid = Payment::where('payment_status', 'paid')->whereNotNull('payment_date')->get(['payment_amount', 'payment_date']);
        $allExp = ClinicExpense::get(['amount', 'expense_date']);

        $paidByMonth = $allPaid->groupBy(fn ($p) => $p->payment_date->format('Y-m'))
            ->map(fn ($items) => round((float) $items->sum('payment_amount'), 2));
        $paidByYear = $allPaid->groupBy(fn ($p) => $p->payment_date->format('Y'))
            ->map(fn ($items) => round((float) $items->sum('payment_amount'), 2));
        $expByYear = $allExp->groupBy(fn ($e) => $e->expense_date->format('Y'))
            ->map(fn ($items) => round((float) $items->sum('amount'), 2));

        $currentMonthKey = today()->format('Y-m');
        $groupedByMonth = $allMatchingExpenses->groupBy(fn ($e) => $e->expense_date->format('Y-m'));
        $latestMonthKey = $groupedByMonth->keys()->sortDesc()->first();

        $monthlyLedgerGroups = $groupedByMonth->sortKeysDesc()->map(function ($items, $monthKey) use ($paidByMonth, $currentMonthKey, $latestMonthKey) {
            $monthRev = (float) ($paidByMonth->get($monthKey, 0.0));
            $monthExp = round((float) $items->sum('amount'), 2);
            $net = round($monthRev - $monthExp, 2);
            $monthCarbon = \Carbon\Carbon::createFromFormat('Y-m', $monthKey);
            return [
                'month_key' => $monthKey,
                'month_label' => $monthCarbon->format('F Y'),
                'is_current_month' => $monthKey === $currentMonthKey,
                'is_latest' => $monthKey === $latestMonthKey,
                'month_revenue' => $monthRev,
                'month_expenses' => $monthExp,
                'month_net_profit' => $net,
                'month_margin_pct' => $monthRev > 0 ? round(($net / $monthRev) * 100, 1) : null,
                'entry_count' => $items->count(),
                'items' => $items,
            ];
        })->values();

        $categoryBreakdown = $allMatchingExpenses->groupBy('category')
            ->map(fn ($items, $cat) => [
                'category' => $cat,
                'count' => $items->count(),
                'amount' => round((float) $items->sum('amount'), 2),
            ])
            ->sortByDesc('amount')
            ->values();

        $allYears = $paidByYear->keys()->merge($expByYear->keys())->unique()->sortDesc()->values();
        $annualLedgerSummary = $allYears->map(function ($year) use ($paidByYear, $expByYear, $allExp) {
            $rev = (float) ($paidByYear->get($year, 0.0));
            $exp = (float) ($expByYear->get($year, 0.0));
            $net = round($rev - $exp, 2);
            $count = $allExp->filter(fn ($e) => $e->expense_date->format('Y') === (string) $year)->count();
            return [
                'year' => $year,
                'revenue' => $rev,
                'expenses' => $exp,
                'net_profit' => $net,
                'margin_pct' => $rev > 0 ? round(($net / $rev) * 100, 1) : null,
                'entry_count' => $count,
            ];
        })->values();

        $periodExpensesTotal = round((float) $allMatchingExpenses->sum('amount'), 2);
        $periodPaidTotal = round((float) $linkedPayments->where('payment_status', 'paid')->sum('payment_amount'), 2);
        $periodPendingTotal = round((float) $linkedPayments->where('payment_status', 'pending')->sum('payment_amount'), 2);
        $periodCancelledTotal = round((float) $linkedPayments->whereIn('payment_status', ['cancelled', 'failed'])->sum('payment_amount'), 2);
        $periodNetProfit = round($periodPaidTotal - $periodExpensesTotal, 2);
        $periodMarginPct = $periodPaidTotal > 0 ? round(($periodNetProfit / $periodPaidTotal) * 100, 1) : null;

        $expenseMonth = round((float) ClinicExpense::whereYear('expense_date', today()->year)->whereMonth('expense_date', today()->month)->sum('amount'), 2);
        $expenseYear = round((float) ClinicExpense::whereYear('expense_date', today()->year)->sum('amount'), 2);
        $revenueMonth = round((float) Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'), 2);
        $revenueYear = round((float) Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'), 2);
        $allTimeRevenue = round((float) $allPaid->sum('payment_amount'), 2);
        $allTimeExpenses = round((float) $allExp->sum('amount'), 2);

        return [
            'expenses' => $allMatchingExpenses,
            'allMatchingExpenses' => $allMatchingExpenses,
            'linkedPayments' => $linkedPayments,
            'categoryBreakdown' => $categoryBreakdown,
            'monthlyLedgerGroups' => $monthlyLedgerGroups,
            'annualLedgerSummary' => $annualLedgerSummary,
            'latestExpense' => ClinicExpense::orderByDesc('expense_date')->orderByDesc('id')->first(),
            'editExpense' => $editExpense,
            'expenseToday' => ClinicExpense::whereDate('expense_date', today())->sum('amount'),
            'expenseMonth' => $expenseMonth,
            'expenseYear' => $expenseYear,
            'revenueMonth' => $revenueMonth,
            'netProfitMonth' => round($revenueMonth - $expenseMonth, 2),
            'revenueYear' => $revenueYear,
            'netProfitYear' => round($revenueYear - $expenseYear, 2),
            'allTimeRevenue' => $allTimeRevenue,
            'allTimeExpenses' => $allTimeExpenses,
            'allTimeNetProfit' => round($allTimeRevenue - $allTimeExpenses, 2),
            'periodExpensesTotal' => $periodExpensesTotal,
            'periodPaidTotal' => $periodPaidTotal,
            'periodPendingTotal' => $periodPendingTotal,
            'periodCancelledTotal' => $periodCancelledTotal,
            'periodNetProfit' => $periodNetProfit,
            'periodMarginPct' => $periodMarginPct,
            'expenseCount' => ClinicExpense::count(),
            'categories' => ['Staffing', 'Rent', 'Utilities', 'Medical supplies', 'Equipment', 'Pharmacy', 'Maintenance', 'Other'],
            'search' => $search,
            'selectedCategory' => $selectedCategory,
            'paymentStatus' => $paymentStatus,
            'selectedMonth' => $selectedMonth,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ];
    }

    public function storeExpense(Request $request)
    {
        $validated = $this->validateExpense($request);
        $validated['recorded_by'] = $request->user()->id;

        ClinicExpense::create($validated);

        return redirect()->route('admin.expenses.index')->with('status', 'Clinic expense recorded. Profit figures now include this expense.');
    }

    public function updateExpense(Request $request, ClinicExpense $clinicExpense)
    {
        $clinicExpense->update($this->validateExpense($request));

        return redirect()->route('admin.expenses.index')->with('status', 'Clinic expense updated.');
    }

    public function destroyExpense(ClinicExpense $clinicExpense)
    {
        $clinicExpense->delete();

        return redirect()->route('admin.expenses.index')->with('status', 'Clinic expense removed.');
    }

    private function validateExpense(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:140'],
            'category' => ['required', Rule::in(['Staffing', 'Rent', 'Utilities', 'Medical supplies', 'Equipment', 'Pharmacy', 'Maintenance', 'Other'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999.99'],
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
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
        ]);

        if ($validated['payment_status'] === 'paid') {
            $paidAt = filled($validated['payment_date'] ?? null)
                ? \Carbon\Carbon::parse($validated['payment_date'])
                : ($payment->payment_date ?? now());
            $appointment = $payment->appointment()->with(['queue', 'medicalRecord'])->first();

            if ($appointment?->medicalRecord && $appointment->appointment_status !== 'cancelled') {
                app(AppointmentPaymentService::class)->markPaid($payment->refresh(), $validated['payment_method'], $paidAt);
            } else {
                $payment->update([
                    'payment_status' => 'paid',
                    'payment_date' => $paidAt,
                    'cancelled_at' => null,
                    'expires_at' => null,
                ]);
                if ($appointment && $appointment->appointment_status !== 'cancelled') {
                    $appointment->update(['appointment_status' => 'completed', 'active_slot_key' => null]);
                    if ($appointment->queue) {
                        $appointment->queue->update(['queue_status' => 'completed']);
                    }
                }
            }
        } else {
            $payment->update([
                'payment_status' => $validated['payment_status'],
                'payment_date' => null,
            ]);
            if (in_array($validated['payment_status'], ['cancelled', 'failed'], true)) {
                app(AppointmentPaymentService::class)->cancel($payment->refresh(), $validated['payment_status']);
            }
        }

        return redirect()->route('admin.payments.show', $payment)->with('status', 'Payment record updated successfully.');
    }

    public function destroyPayment(Payment $payment)
    {
        // Delete payment function: permanently removes one payment record.
        $payment->delete();

        return redirect()->route('admin.payments.index')->with('status', 'Payment record deleted permanently.');
    }

    public function reports(Request $request)
    {
        // Report page: full clinic income, role-based Doctor/Staff/Admin breakdowns by name, and printable reports.
        return view('admin.reports.index', $this->buildRoleReports($request));
    }

    public function printOverallReport(Request $request)
    {
        // Single-page landscape overall report with compact tables across Doctors, Staff, Admins, and Visits.
        return view('admin.reports.print-overall', $this->buildRoleReports($request));
    }

    public function exportReportsCsv(Request $request)
    {
        $data = $this->buildRoleReports($request);
        $filename = 'blossom-clinic-reports-' . today()->format('Y-m-d') . '.csv';
        $headers = [
            'Appt ID', 'Date', 'Slot', 'Queue', 'Visit Type', 'Appointment Status',
            'Patient ID', 'Patient Name', 'IC Number', 'Doctor', 'Room', 'Staff Screener',
            'Height (cm)', 'Weight (kg)', 'BMI', 'Temp (C)', 'BP', 'SpO2 (%)', 'HR', 'Pulse', 'Pain',
            'Blood FBC', 'Blood Sugar', 'Blood Lipid', 'Urine/Kidney', 'Eyes', 'Colour Blindness',
            'Diagnosis', 'Treatment', 'Medication', 'Follow-Up', 'Fee (RM)', 'Payment Method', 'Payment Ref', 'Payment Status',
        ];
        $rows = $data['completedReports']->map(function (Appointment $a) {
            $scr = $a->screening;
            $rec = $a->medicalRecord;
            return [
                $a->id,
                $a->appointment_date?->format('Y-m-d') ?? '',
                $a->slotWindowLabel(),
                $a->queue?->queue_number ?? '',
                $a->isMedicalCheckup() ? 'Medical Checkup (B)' : 'Outpatient (A)',
                $a->appointment_status,
                $a->patient_id,
                $a->patient?->patient_name ?? '',
                $a->patient?->ic_number ?? '',
                $a->doctor?->doctor_name ?? '',
                $a->doctor?->room ?? $a->queue?->room ?? '',
                $scr?->recorder?->name ?? '',
                $a->height_cm ?? '',
                $a->weight_kg ?? '',
                $a->bmi ?? '',
                $scr?->temperature_c ?? '',
                $scr && $scr->hasBloodPressure() ? $scr->bp_systolic . '/' . $scr->bp_diastolic : '',
                $scr?->spo2_percent ?? '',
                $scr?->heart_rate_bpm ?? '',
                $scr?->pulse_bpm ?? '',
                $scr?->pain_score ?? '',
                $scr?->blood_fbc_result ?? '',
                $scr?->blood_sugar_result ?? '',
                $scr?->blood_lipid_result ?? '',
                $scr?->urine_result ?? '',
                $scr && $scr->hasEyesTest() ? $scr->eyes_left . '/' . $scr->eyes_right : '',
                $scr?->colour_blindness_result ?? '',
                $rec?->diagnosis ?? '',
                $rec?->treatment ?? '',
                $rec?->medicine ?? '',
                ($rec?->follow_up_date ?? $rec?->follow_up_at)?->format('Y-m-d') ?? '',
                number_format((float) ($rec?->consultation_fee ?? $a->payment?->payment_amount ?? 0), 2, '.', ''),
                $a->payment?->payment_method ?? '',
                $a->payment?->gateway_reference ?? '',
                strtoupper((string) ($a->payment?->payment_status ?? 'pending')),
            ];
        });

        return $this->streamCsvDownload($filename, $headers, $rows);
    }

    public function printReports()
    {
        // Print all reports: prepares all completed consultation reports for printing.
        return view('admin.reports.print', [
            'appointments' => Appointment::with(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue'])
                ->whereHas('medicalRecord')
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')->orderByDesc('id')
                ->get(),
            'single' => false,
            'viewerRole' => 'admin',
        ]);
    }

    public function printReport(Appointment $appointment)
    {
        // View / Print one report: prepares a selected consultation report for viewing, PDF download, or printing.
        return view('admin.reports.print', [
            'appointments' => collect([$appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue'])]),
            'single' => true,
            'viewerRole' => 'admin',
            'backRoute' => route('admin.reports.index'),
            'downloadRoute' => route('admin.reports.download-one', $appointment),
            'editScreeningRoute' => route('admin.appointments.show', $appointment),
            'screeningUpdateRoute' => route('admin.appointments.screening.update', $appointment),
            'reportUpdateRoute' => route('admin.reports.update', $appointment),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'slotWindows' => \App\Support\ClinicHours::SLOT_WINDOWS,
        ]);
    }

    public function updateReport(Request $request, Appointment $appointment)
    {
        $appointment->load(['patient.user', 'doctor', 'payment', 'medicalRecord', 'screening', 'queue']);
        $patient = $appointment->patient;
        $userId = $patient?->user_id;

        $validated = $request->validate([
            'patient_name' => ['required', 'string', 'max:120'],
            'ic_number' => ['required', 'string', 'max:30'],
            'phone_number' => ['required', 'string', 'max:30'],
            'patient_email' => [
                'required', 'email', 'max:255',
                Rule::unique('patients', 'email')->ignore($patient?->id),
                $userId ? Rule::unique('users', 'email')->ignore($userId) : 'nullable',
            ],
            'service_type' => ['required', Rule::in(['outpatient', 'medical_checkup'])],
            'appointment_date' => ['required', 'date'],
            'slot_window' => ['nullable', Rule::in(array_keys(\App\Support\ClinicHours::SLOT_WINDOWS))],
            'doctor_id' => ['nullable', 'exists:doctors,id'],
            'queue_number' => ['nullable', 'string', 'max:20'],
            'queue_room' => ['nullable', 'string', 'max:60'],
            'symptoms_text' => ['nullable', 'string', 'max:500'],
            'reason' => ['nullable', 'string', 'max:255'],
            'follow_up_date' => ['nullable', 'date'],
            'record_date' => ['nullable', 'date'],
            'height_cm' => ['nullable', 'numeric', 'between:40,250'],
            'weight_kg' => ['nullable', 'numeric', 'between:2,350'],
            'temperature_c' => ['nullable', 'numeric', 'between:30,45'],
            'temperature_status' => ['nullable', 'in:normal,abnormal'],
            'blood_pressure_systolic' => ['nullable', 'integer', 'between:50,260'],
            'blood_pressure_diastolic' => ['nullable', 'integer', 'between:30,180'],
            'vital_signs_status' => ['nullable', 'in:normal,abnormal'],
            'spo2_percent' => ['nullable', 'integer', 'between:50,100'],
            'heart_rate_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pulse_bpm' => ['nullable', 'integer', 'between:30,220'],
            'pain_score' => ['nullable', 'integer', 'between:0,10'],
            'bp_notes' => ['nullable', 'string', 'max:255'],
            'blood_fbc_result' => ['nullable', 'string', 'max:120'],
            'blood_sugar_result' => ['nullable', 'string', 'max:120'],
            'blood_lipid_result' => ['nullable', 'string', 'max:120'],
            'blood_test_status' => ['nullable', 'in:normal,abnormal'],
            'blood_test_notes' => ['nullable', 'string', 'max:255'],
            'urine_test_result' => ['nullable', 'string', 'max:120'],
            'urine_test_status' => ['nullable', 'in:normal,abnormal'],
            'urine_test_notes' => ['nullable', 'string', 'max:255'],
            'eyes_test_left' => ['nullable', 'string', 'max:60'],
            'eyes_test_right' => ['nullable', 'string', 'max:60'],
            'eyes_test_status' => ['nullable', 'in:normal,abnormal'],
            'eyes_test_notes' => ['nullable', 'string', 'max:255'],
            'colour_blindness_result' => ['nullable', 'string', 'max:120'],
            'colour_blindness_status' => ['nullable', 'in:normal,abnormal'],
            'colour_blindness_notes' => ['nullable', 'string', 'max:255'],
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['required', 'string', 'max:2000'],
            'medicine' => ['nullable', 'string', 'max:2000'],
            'prescription_record' => ['nullable', 'string', 'max:4000'],
            'notes' => ['nullable', 'string', 'max:4000'],
            'consultation_fee' => ['required', 'numeric', 'min:0', 'max:10000'],
            'payment_method' => ['nullable', 'string', 'max:80'],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded', 'cancelled'])],
            'gateway_reference' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($request, $appointment, $patient, $validated) {
            if ($patient) {
                $patient->update([
                    'patient_name' => $validated['patient_name'],
                    'ic_number' => $validated['ic_number'],
                    'phone_number' => $validated['phone_number'],
                    'email' => $validated['patient_email'],
                ]);
                if ($patient->user) {
                    $patient->user->update([
                        'name' => $validated['patient_name'],
                        'email' => $validated['patient_email'],
                    ]);
                }
            }

            $height = isset($validated['height_cm']) && $validated['height_cm'] !== '' ? (float) $validated['height_cm'] : null;
            $weight = isset($validated['weight_kg']) && $validated['weight_kg'] !== '' ? (float) $validated['weight_kg'] : null;
            $bmi = ($height && $weight && $height > 0) ? round($weight / pow($height / 100, 2), 2) : null;

            $symptomsArray = array_values(array_filter(array_map('trim', explode(',', (string) ($validated['symptoms_text'] ?? ''))), fn ($s) => $s !== ''));
            $slotWindow = $validated['slot_window'] ?: $appointment->slot_window;
            $appointmentTime = ($slotWindow && isset(\App\Support\ClinicHours::SLOT_WINDOWS[$slotWindow]))
                ? \App\Support\ClinicHours::SLOT_WINDOWS[$slotWindow]['start'] . ':00'
                : $appointment->appointment_time;

            $apptUpdate = [
                'service_type' => $validated['service_type'],
                'appointment_date' => $validated['appointment_date'],
                'slot_window' => $slotWindow,
                'appointment_time' => $appointmentTime,
                'doctor_id' => $validated['doctor_id'] ?: null,
                'symptom_details' => $symptomsArray,
                'reason' => $validated['reason'] ?? null,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'bmi' => $bmi,
            ];
            if ($height !== null && $appointment->height_source === 'prototype_scaled' && (float) $appointment->height_cm !== $height) {
                $apptUpdate['height_source'] = 'manual';
            }
            $appointment->update($apptUpdate);

            if ($appointment->queue) {
                $queueUpdate = [];
                if (array_key_exists('queue_number', $validated)) {
                    $queueUpdate['queue_number'] = $validated['queue_number'] ?: $appointment->queue->queue_number;
                }
                if (array_key_exists('queue_room', $validated)) {
                    $queueUpdate['room'] = $validated['queue_room'] ?: $appointment->queue->room;
                }
                if ($queueUpdate) {
                    $appointment->queue->update($queueUpdate);
                }
            }

            $screeningFields = [
                'temperature_c' => 'temperature_c',
                'temperature_status' => 'temperature_status',
                'blood_pressure_systolic' => 'bp_systolic',
                'blood_pressure_diastolic' => 'bp_diastolic',
                'vital_signs_status' => 'vital_signs_status',
                'spo2_percent' => 'spo2_percent',
                'heart_rate_bpm' => 'heart_rate_bpm',
                'pulse_bpm' => 'pulse_bpm',
                'pain_score' => 'pain_score',
                'bp_notes' => 'bp_notes',
                'blood_fbc_result' => 'blood_fbc_result',
                'blood_sugar_result' => 'blood_sugar_result',
                'blood_lipid_result' => 'blood_lipid_result',
                'blood_test_status' => 'blood_test_status',
                'blood_test_notes' => 'blood_test_notes',
                'urine_test_result' => 'urine_result',
                'urine_test_status' => 'urine_test_status',
                'urine_test_notes' => 'urine_notes',
                'eyes_test_left' => 'eyes_left',
                'eyes_test_right' => 'eyes_right',
                'eyes_test_status' => 'eyes_test_status',
                'eyes_test_notes' => 'eyes_notes',
                'colour_blindness_result' => 'colour_blindness_result',
                'colour_blindness_status' => 'colour_blindness_status',
                'colour_blindness_notes' => 'colour_blindness_notes',
            ];
            $screeningPayload = [];
            $hasAnyScreening = false;
            foreach ($screeningFields as $inputKey => $dbKey) {
                if (array_key_exists($inputKey, $validated)) {
                    $val = $validated[$inputKey];
                    $val = ($val === '' || $val === null) ? null : $val;
                    $screeningPayload[$dbKey] = $val;
                    if ($val !== null) {
                        $hasAnyScreening = true;
                    }
                }
            }
            if ($hasAnyScreening || $appointment->screening) {
                $now = now();
                $screeningPayload['recorded_by'] = $appointment->screening?->recorded_by ?? $request->user()->id;
                if (($screeningPayload['temperature_c'] ?? null) !== null && ! $appointment->screening?->temperature_recorded_at) {
                    $screeningPayload['temperature_recorded_at'] = $now;
                }
                if (($screeningPayload['bp_systolic'] ?? null) !== null && ! $appointment->screening?->bp_recorded_at) {
                    $screeningPayload['bp_recorded_at'] = $now;
                }
                if (($screeningPayload['blood_fbc_result'] ?? null) !== null && ! $appointment->screening?->blood_test_recorded_at) {
                    $screeningPayload['blood_test_recorded_at'] = $now;
                }
                if (($screeningPayload['urine_result'] ?? null) !== null && ! $appointment->screening?->urine_recorded_at) {
                    $screeningPayload['urine_recorded_at'] = $now;
                }
                if (($screeningPayload['eyes_left'] ?? null) !== null && ! $appointment->screening?->eyes_recorded_at) {
                    $screeningPayload['eyes_recorded_at'] = $now;
                }
                if (($screeningPayload['colour_blindness_result'] ?? null) !== null && ! $appointment->screening?->colour_blindness_recorded_at) {
                    $screeningPayload['colour_blindness_recorded_at'] = $now;
                }
                \App\Models\AppointmentScreening::updateOrCreate(
                    ['appointment_id' => $appointment->id],
                    $screeningPayload
                );
            }

            \App\Models\MedicalRecord::updateOrCreate(
                ['appointment_id' => $appointment->id],
                [
                    'patient_id' => $appointment->patient_id,
                    'doctor_id' => $validated['doctor_id'] ?: ($appointment->medicalRecord?->doctor_id ?? $appointment->doctor_id),
                    'diagnosis' => $validated['diagnosis'],
                    'treatment' => $validated['treatment'],
                    'medicine' => $validated['medicine'] ?? null,
                    'prescription_record' => $validated['prescription_record'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                    'consultation_fee' => $validated['consultation_fee'],
                    'follow_up_date' => $validated['follow_up_date'] ?? null,
                    'record_date' => $validated['record_date'] ?? ($appointment->medicalRecord?->record_date?->toDateString() ?? $validated['appointment_date']),
                ]
            );

            $payStatus = $validated['payment_status'] ?? ($appointment->payment?->payment_status ?? 'pending');
            $payMethod = $validated['payment_method'] ?? ($appointment->payment?->payment_method ?? 'FPX Online Banking');
            $payPayload = [
                'payment_amount' => $validated['consultation_fee'],
                'payment_method' => $payMethod,
                'payment_status' => $payStatus,
            ];
            if (array_key_exists('gateway_reference', $validated) && $validated['gateway_reference'] !== null) {
                $payPayload['gateway_reference'] = $validated['gateway_reference'];
            }
            if ($payStatus === 'paid' && ! $appointment->payment?->payment_date) {
                $payPayload['payment_date'] = now();
            }
            if ($appointment->payment || isset($validated['payment_status'])) {
                Payment::updateOrCreate(
                    ['appointment_id' => $appointment->id],
                    $payPayload
                );
            }
        });

        return redirect()->route('admin.reports.print-one', $appointment)
            ->with('status', 'Clinical report updated successfully.');
    }

    public function downloadReport(Appointment $appointment, ClinicalReportPdfService $pdf)
    {
        // Download one report: streams a real PDF matching the View 1:1.
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);
        abort_if(! $appointment->medicalRecord, 404);

        $filename = 'blossom-report-' . str($appointment->patient->patient_name)->slug() . '-' . $appointment->appointment_date->format('Y-m-d') . '.pdf';

        return $pdf->download(collect([$appointment]), 'admin', $filename);
    }

    private function buildRoleReports(Request $request): array
    {
        $roleFilter = in_array($request->query('role'), ['all', 'doctor', 'staff', 'admin'], true)
            ? $request->query('role')
            : 'all';
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;
        $userName = trim((string) ($request->query('user_name') ?: $request->query('search')));
        $paymentStatus = trim((string) $request->query('payment_status'));
        $appointmentStatus = trim((string) $request->query('appointment_status'));
        $doctorFilter = trim((string) $request->query('doctor_id'));
        $clinicalFlag = in_array($request->query('clinical_flag'), ['abnormal', 'normal', 'follow_up'], true)
            ? $request->query('clinical_flag')
            : '';
        $selectedMonth = trim((string) $request->query('month'));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        if ($selectedMonth !== '' && preg_match('/^\d{4}-\d{2}$/', $selectedMonth) && ! $dateFrom && ! $dateTo) {
            $m = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth);
            $dateFrom = $m->copy()->startOfMonth()->toDateString();
            $dateTo = $m->copy()->endOfMonth()->toDateString();
        }

        $paidPayments = Payment::where('payment_status', 'paid')
            ->with(['appointment.patient', 'appointment.doctor'])
            ->when($dateFrom, fn ($q) => $q->whereDate('payment_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('payment_date', '<=', $dateTo))
            ->when($serviceType, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('service_type', $serviceType)))
            ->when($doctorFilter !== '' && ctype_digit($doctorFilter), fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('doctor_id', (int) $doctorFilter)))
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();

        $pendingPaymentsTotal = (float) Payment::where('payment_status', 'pending')
            ->when($dateFrom, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->whereDate('appointment_date', '>=', $dateFrom)))
            ->when($dateTo, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->whereDate('appointment_date', '<=', $dateTo)))
            ->when($serviceType, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('service_type', $serviceType)))
            ->when($doctorFilter !== '' && ctype_digit($doctorFilter), fn ($q) => $q->whereHas('appointment', fn ($a) => $a->where('doctor_id', (int) $doctorFilter)))
            ->sum('payment_amount');

        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue'])
            ->when($dateFrom, fn ($q) => $q->whereDate('appointment_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('appointment_date', '<=', $dateTo))
            ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType))
            ->when($appointmentStatus !== '', fn ($q) => $q->where('appointment_status', $appointmentStatus))
            ->when($doctorFilter !== '' && ctype_digit($doctorFilter), fn ($q) => $q->where('doctor_id', (int) $doctorFilter))
            ->when($paymentStatus !== '', fn ($q) => $q->whereHas('payment', fn ($p) => $p->where('payment_status', $paymentStatus)))
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();

        $doctorReports = Doctor::orderBy('id')->get()
            ->when($doctorFilter !== '' && ctype_digit($doctorFilter), fn ($col) => $col->where('id', (int) $doctorFilter))
            ->when($userName !== '' && in_array($roleFilter, ['all', 'doctor'], true), fn ($col) => $col->filter(fn ($d) => stripos($d->doctor_name, $userName) !== false || stripos((string) $d->specialization, $userName) !== false || stripos((string) $d->room, $userName) !== false))
            ->map(function (Doctor $doctor) use ($appointments) {
                $docVisits = $appointments->where('doctor_id', $doctor->id)->where('appointment_status', '!=', 'cancelled');
                $completed = $docVisits->filter(fn ($a) => $a->medicalRecord !== null);

                return [
                    'id' => $doctor->id,
                    'name' => $doctor->doctor_name,
                    'email' => $doctor->email,
                    'specialization' => $doctor->specialization,
                    'room' => $doctor->room,
                    'total_visits' => $docVisits->count(),
                    'outpatient_count' => $docVisits->filter(fn ($a) => ($a->service_type ?? 'outpatient') === 'outpatient')->count(),
                    'checkup_count' => $docVisits->where('service_type', 'medical_checkup')->count(),
                    'completed_count' => $completed->count(),
                    'follow_ups_count' => $completed->filter(fn ($a) => $a->medicalRecord?->follow_up_date || $a->medicalRecord?->follow_up_at)->count(),
                    'revenue' => (float) $docVisits->sum(fn ($a) => $a->payment?->payment_status === 'paid' ? (float) $a->payment->payment_amount : 0),
                ];
            })->values();

        $screeningsByRecorder = AppointmentScreening::with('appointment')
            ->when($dateFrom, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->whereDate('appointment_date', '>=', $dateFrom)))
            ->when($dateTo, fn ($q) => $q->whereHas('appointment', fn ($a) => $a->whereDate('appointment_date', '<=', $dateTo)))
            ->get()
            ->groupBy('recorded_by');

        $staffReports = User::where('role', 'staff')->orderBy('id')->get()
            ->when($userName !== '' && in_array($roleFilter, ['all', 'staff'], true), fn ($col) => $col->filter(fn ($u) => stripos($u->name, $userName) !== false || stripos($u->email, $userName) !== false))
            ->map(function (User $staff) use ($screeningsByRecorder) {
                $rows = $screeningsByRecorder->get($staff->id, collect());

                return [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'screenings_recorded' => $rows->count(),
                    'temperatures_recorded' => $rows->filter(fn ($s) => $s->hasTemperature())->count(),
                    'checkups_screened' => $rows->filter(fn ($s) => $s->appointment?->service_type === 'medical_checkup')->count(),
                    'last_recorded_at' => $rows->max('updated_at'),
                ];
            })->values();

        $expensesList = ClinicExpense::with('recordedBy:id,name')
            ->when($dateFrom, fn ($q) => $q->whereDate('expense_date', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('expense_date', '<=', $dateTo))
            ->orderByDesc('expense_date')
            ->orderByDesc('id')
            ->get();
        $expensesTotal = round((float) $expensesList->sum('amount'), 2);
        $paidTotal = round((float) $paidPayments->sum('payment_amount'), 2);
        $netProfitTotal = round($paidTotal - $expensesTotal, 2);
        $profitMarginPct = $paidTotal > 0 ? round(($netProfitTotal / $paidTotal) * 100, 1) : null;

        $hasAbnormal = function (Appointment $a): bool {
            $s = $a->screening;
            if (! $s) {
                return false;
            }
            return in_array('abnormal', [
                $s->temperature_status, $s->vital_signs_status, $s->blood_test_status,
                $s->urine_test_status, $s->eyes_test_status, $s->colour_blindness_status,
            ], true);
        };

        $completedReports = $appointments->filter(fn ($a) => $a->medicalRecord !== null)->values();
        $abnormalReportsCount = $completedReports->filter($hasAbnormal)->count();
        $followUpReportsCount = $completedReports->filter(fn ($a) => $a->medicalRecord?->follow_up_date || $a->medicalRecord?->follow_up_at)->count();

        if ($clinicalFlag === 'abnormal') {
            $completedReports = $completedReports->filter($hasAbnormal)->values();
        } elseif ($clinicalFlag === 'normal') {
            $completedReports = $completedReports->filter(fn ($a) => ! $hasAbnormal($a))->values();
        } elseif ($clinicalFlag === 'follow_up') {
            $completedReports = $completedReports->filter(fn ($a) => $a->medicalRecord?->follow_up_date || $a->medicalRecord?->follow_up_at)->values();
        }

        if ($userName !== '') {
            $tokens = preg_split('/\s+/', mb_strtolower($userName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $completedReports = $completedReports->filter(function (Appointment $a) use ($tokens, $hasAbnormal) {
                $scr = $a->screening;
                $rec = $a->medicalRecord;
                $pay = $a->payment;
                $pt = $a->patient;
                $doc = $a->doctor;
                $haystack = mb_strtolower(implode(' ', array_filter([
                    '#' . $a->id, $a->id,
                    $pt ? '#' . $pt->id : '', $pt?->id,
                    $pt?->patient_name, $pt?->ic_number, $pt?->phone_number, $pt?->email,
                    $doc?->doctor_name, $doc?->room, $doc?->specialization,
                    $scr?->recorder?->name,
                    $a->queue?->queue_number, $a->queue?->room,
                    $a->service_type, $a->serviceTypeLabel(),
                    $a->isMedicalCheckup() ? 'medical checkup b' : 'outpatient a',
                    $a->appointment_status, $a->careStatus(),
                    $pay?->payment_status, $pay?->payment_method, $pay?->gateway_reference,
                    $pay ? number_format((float) $pay->payment_amount, 2, '.', '') : '',
                    $rec ? number_format((float) ($rec->consultation_fee ?? 0), 2, '.', '') : '',
                    $a->appointment_date?->format('Y-m-d'),
                    $a->appointment_date?->format('d/m/Y'),
                    $a->appointment_date?->format('d M Y'),
                    $a->appointment_date?->format('M d, Y'),
                    $a->slotWindowLabel(),
                    $a->height_cm !== null ? $a->height_cm . ' ' . round((float) $a->height_cm) . 'cm height' : '',
                    $a->weight_kg !== null ? $a->weight_kg . ' ' . rtrim(rtrim(number_format((float) $a->weight_kg, 1, '.', ''), '0'), '.') . 'kg weight' : '',
                    $a->bmi !== null ? $a->bmi . ' bmi' : '',
                    $scr?->temperature_c !== null ? $scr->temperature_c . ' ' . number_format((float) $scr->temperature_c, 1, '.', '') . '°c temp temperature' : '',
                    $scr && $scr->hasBloodPressure() ? $scr->bp_systolic . '/' . $scr->bp_diastolic . ' bp' : '',
                    $scr?->spo2_percent !== null ? $scr->spo2_percent . '% spo2' : '',
                    $scr?->heart_rate_bpm !== null ? $scr->heart_rate_bpm . ' hr' : '',
                    $scr?->pulse_bpm !== null ? $scr->pulse_bpm . ' pulse' : '',
                    $scr?->pain_score !== null ? 'pain ' . $scr->pain_score : '',
                    $scr?->blood_fbc_result, $scr?->blood_sugar_result, $scr?->blood_lipid_result,
                    $scr?->urine_result, $scr?->eyes_left, $scr?->eyes_right, $scr?->colour_blindness_result,
                    $scr?->temperature_status, $scr?->vital_signs_status, $scr?->blood_test_status,
                    $scr?->urine_test_status, $scr?->eyes_test_status, $scr?->colour_blindness_status,
                    $hasAbnormal($a) ? 'abnormal' : 'normal',
                    $rec?->diagnosis, $rec?->treatment, $rec?->medicine, $rec?->prescription_record, $rec?->notes,
                    ($rec?->follow_up_date ?? $rec?->follow_up_at)?->format('Y-m-d'),
                    ($rec?->follow_up_date ?? $rec?->follow_up_at)?->format('d M Y'),
                    ($rec?->follow_up_date ?? $rec?->follow_up_at) ? 'follow-up follow up' : '',
                ])));
                foreach ($tokens as $tok) {
                    if (strpos($haystack, $tok) === false) {
                        return false;
                    }
                }
                return true;
            })->values();
        }

        $adminReports = User::where('role', 'admin')->orderBy('id')->get()
            ->when($userName !== '' && in_array($roleFilter, ['all', 'admin'], true), fn ($col) => $col->filter(fn ($u) => stripos($u->name, $userName) !== false || stripos($u->email, $userName) !== false))
            ->map(fn (User $admin) => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'paid_revenue' => $paidTotal,
                'expenses_total' => $expensesTotal,
                'net_profit' => $netProfitTotal,
                'outpatient_total' => $appointments->filter(fn ($a) => ($a->service_type ?? 'outpatient') === 'outpatient')->count(),
                'checkup_total' => $appointments->where('service_type', 'medical_checkup')->count(),
                'completed_reports' => $completedReports->count(),
            ])->values();

        return [
            'roleFilter' => $roleFilter,
            'serviceType' => $serviceType,
            'userName' => $userName,
            'paymentStatus' => $paymentStatus,
            'appointmentStatus' => $appointmentStatus,
            'doctorFilter' => $doctorFilter,
            'clinicalFlag' => $clinicalFlag,
            'doctorsList' => Doctor::orderBy('doctor_name')->get(['id', 'doctor_name', 'room']),
            'abnormalReportsCount' => $abnormalReportsCount,
            'followUpReportsCount' => $followUpReportsCount,
            'selectedMonth' => $selectedMonth,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'paidTotal' => $paidTotal,
            'pendingTotal' => $pendingPaymentsTotal,
            'expensesTotal' => $expensesTotal,
            'expensesList' => $expensesList,
            'netProfitTotal' => $netProfitTotal,
            'profitMarginPct' => $profitMarginPct,
            'allAppointments' => $appointments,
            'outpatientCount' => $completedReports->filter(fn ($a) => ($a->service_type ?? 'outpatient') === 'outpatient')->count(),
            'medicalCheckupCount' => $completedReports->where('service_type', 'medical_checkup')->count(),
            'paymentByDoctor' => $paidPayments
                ->groupBy(fn ($payment) => $payment->appointment->doctor?->doctor_name ?? 'Next available doctor')
                ->map(fn ($items) => $items->sum('payment_amount')),
            'patientsHandledByDoctor' => $appointments
                ->where('appointment_status', 'completed')
                ->groupBy(fn ($appointment) => $appointment->doctor?->doctor_name ?? 'Next available doctor')
                ->map(fn ($items) => $items->count()),
            'doctorReports' => $doctorReports,
            'staffReports' => $staffReports,
            'adminReports' => $adminReports,
            'completedReports' => $completedReports,
            'recentPayments' => $paidPayments->take(8),
        ];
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
        if (is_string($request->input('email'))) {
            $request->merge(['email' => \Illuminate\Support\Str::lower(trim($request->input('email')))]);
        }
        $validated = $request->validate([
            'admin_name' => ['required', ...ClinicInputRules::fullName()],
            'display_name' => ClinicInputRules::displayName(),
            'email' => ['required', 'email', 'max:255', Rule::unique('admin_profiles', 'email')->ignore($admin->id), Rule::unique('users', 'email')->ignore($admin->user_id)],
            'phone_number' => ['nullable', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $admin->phone_number)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', ClinicInputRules::password()],
        ], ClinicInputRules::messages());

        $displayName = array_key_exists('display_name', $validated) ? (filled($validated['display_name']) ? trim($validated['display_name']) : null) : $request->user()->display_name;
        unset($validated['display_name']);

        $request->validate(['avatar_choice' => ['nullable', 'integer', 'between:1,6']]);
        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $this->storeAvatar($request, $admin->avatar);
        } else {
            unset($validated['avatar']);
            if ($request->filled('avatar_choice')) $validated['avatar'] = 'images/avatars/bloom-' . (int) $request->avatar_choice . '.svg';
        }

        $password = $validated['password'] ?? null;
        unset($validated['current_password'], $validated['password'], $validated['password_confirmation']);

        $admin->update($validated);
        $user = $admin->user;
        $emailChanged = $user && strcasecmp((string) $user->email, (string) $validated['email']) !== 0;
        $userData = [
            'name' => $validated['admin_name'],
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

    private function adminSummaryData(): array
    {
        // Dashboard summary data: prepares current clinic operations and financial snapshots.
        $today = today();
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue', 'screening'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->take(8)
            ->get();
        $payments = Payment::with('appointment.patient', 'appointment.doctor')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->take(7)
            ->get();
        $queues = ClinicQueue::with('appointment.patient', 'appointment.doctor')
            ->whereIn('queue_status', ['awaiting_scan', 'waiting', 'called', 'in_consultation'])
            ->whereHas('appointment', fn ($query) => $query->whereDate('appointment_date', $today))
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();

        $revenueToday = Payment::where('payment_status', 'paid')->whereDate('payment_date', $today)->sum('payment_amount');
        $revenueMonth = Payment::where('payment_status', 'paid')->whereYear('payment_date', $today->year)->whereMonth('payment_date', $today->month)->sum('payment_amount');
        $revenueYear = Payment::where('payment_status', 'paid')->whereYear('payment_date', $today->year)->sum('payment_amount');
        $paidTotal = Payment::where('payment_status', 'paid')->sum('payment_amount');
        $expenseToday = ClinicExpense::whereDate('expense_date', $today)->sum('amount');
        $expenseMonth = ClinicExpense::whereYear('expense_date', $today->year)->whereMonth('expense_date', $today->month)->sum('amount');
        $expenseYear = ClinicExpense::whereYear('expense_date', $today->year)->sum('amount');
        $expenseTotal = ClinicExpense::sum('amount');
        $profitToday = $revenueToday - $expenseToday;
        $profitMonth = $revenueMonth - $expenseMonth;
        $profitYear = $revenueYear - $expenseYear;
        $lifetimeProfit = $paidTotal - $expenseTotal;
        $pendingPaymentTotal = Payment::where('payment_status', 'pending')->sum('payment_amount');
        $pendingPaymentCount = Payment::where('payment_status', 'pending')->count();
        $previousMonth = $today->copy()->subMonthNoOverflow();
        $previousMonthRevenue = Payment::where('payment_status', 'paid')
            ->whereYear('payment_date', $previousMonth->year)
            ->whereMonth('payment_date', $previousMonth->month)
            ->sum('payment_amount');
        $revenueChangePercent = $previousMonthRevenue > 0
            ? round((($revenueMonth - $previousMonthRevenue) / $previousMonthRevenue) * 100, 1)
            : null;
        $previousMonthExpense = ClinicExpense::whereYear('expense_date', $previousMonth->year)
            ->whereMonth('expense_date', $previousMonth->month)
            ->sum('amount');
        $previousMonthProfit = $previousMonthRevenue - $previousMonthExpense;
        $profitChangePercent = $previousMonthProfit > 0
            ? round((($profitMonth - $previousMonthProfit) / $previousMonthProfit) * 100, 1)
            : null;

        $todayAppointmentsCount = Appointment::whereDate('appointment_date', $today)
            ->where('appointment_status', '!=', 'cancelled')
            ->count();
        $outpatientTodayCount = Appointment::whereDate('appointment_date', $today)
            ->where('appointment_status', '!=', 'cancelled')
            ->where('service_type', 'outpatient')
            ->count();
        $medicalCheckupTodayCount = Appointment::whereDate('appointment_date', $today)
            ->where('appointment_status', '!=', 'cancelled')
            ->where('service_type', 'medical_checkup')
            ->count();
        $completedTodayCount = Appointment::whereDate('appointment_date', $today)
            ->where('appointment_status', 'completed')
            ->count();
        $consultedTodayCount = Appointment::whereDate('appointment_date', $today)
            ->whereHas('medicalRecord')
            ->count();
        $todayQueueCounts = $queues->countBy('queue_status');
        $activeQueueCount = $todayQueueCounts->only(['waiting', 'called', 'in_consultation'])->sum();

        $rangeStart = $today->copy()->startOfMonth()->subMonthsNoOverflow(11)->startOfDay();
        $rangeEnd = $today->copy()->endOfDay();

        $allRangeAppointments = Appointment::with([
            'patient:id,patient_name',
            'doctor:id,doctor_name,room',
            'payment:id,appointment_id,payment_amount,payment_status,payment_method,payment_date',
            'queue:id,appointment_id,queue_number,queue_status',
        ])
            ->whereDate('appointment_date', '>=', $rangeStart->toDateString())
            ->whereDate('appointment_date', '<=', $rangeEnd->toDateString())
            ->get();

        $allRangePaidPayments = Payment::where('payment_status', 'paid')
            ->whereDate('payment_date', '>=', $rangeStart->toDateString())
            ->whereDate('payment_date', '<=', $rangeEnd->toDateString())
            ->with([
                'appointment:id,patient_id,doctor_id,service_type,appointment_date',
                'appointment.doctor:id,doctor_name,room',
            ])
            ->get();

        $allRangeExpenses = ClinicExpense::whereDate('expense_date', '>=', $rangeStart->toDateString())
            ->whereDate('expense_date', '<=', $rangeEnd->toDateString())
            ->get();

        $buildBucket = function ($start, $end, string $key, string $label, string $fullDate) use ($allRangeAppointments, $allRangePaidPayments, $allRangeExpenses): array {
            $startStr = $start->toDateString();
            $endStr = $end->toDateString();

            $bucketAppts = $allRangeAppointments->filter(function ($a) use ($startStr, $endStr) {
                $d = $a->appointment_date?->toDateString();
                return $d !== null && $d >= $startStr && $d <= $endStr;
            });

            $bucketPayments = $allRangePaidPayments->filter(function ($p) use ($startStr, $endStr) {
                $d = $p->payment_date?->toDateString();
                return $d !== null && $d >= $startStr && $d <= $endStr;
            });

            $bucketExpenses = $allRangeExpenses->filter(function ($e) use ($startStr, $endStr) {
                $d = $e->expense_date?->toDateString();
                return $d !== null && $d >= $startStr && $d <= $endStr;
            });

            $revenue = round((float) $bucketPayments->sum('payment_amount'), 2);
            $expenses = round((float) $bucketExpenses->sum('amount'), 2);
            $profit = round($revenue - $expenses, 2);
            $transactions = $bucketPayments->count();
            $avgBill = $transactions > 0 ? round($revenue / $transactions, 2) : 0.0;
            $marginPct = $revenue > 0 ? round(($profit / $revenue) * 100, 1) : null;

            $topExpGroup = $bucketExpenses
                ->groupBy(fn ($e) => $e->category ?: 'General')
                ->map(fn ($items) => round((float) $items->sum('amount'), 2))
                ->sortDesc();
            $topExpenseCategory = $topExpGroup->isNotEmpty()
                ? $topExpGroup->keys()->first() . ' (RM ' . number_format((float) $topExpGroup->first(), 2) . ')'
                : 'None';

            $unpaidAppts = $bucketAppts->filter(fn ($a) => $a->appointment_status !== 'cancelled'
                && ($a->payment?->payment_status === 'pending' || $a->appointment_status === 'payment_required'));
            $unpaidCount = $unpaidAppts->count();
            $unpaidAmount = round((float) $unpaidAppts->sum(fn ($a) => (float) ($a->payment?->payment_amount ?? 0)), 2);

            $completed = $bucketAppts->where('appointment_status', 'completed')->count();
            $pending = $bucketAppts->filter(fn ($a) => in_array($a->appointment_status, ['booked', 'awaiting_qr_scan', 'waiting', 'in_consultation'], true))->count();
            $cancelled = $bucketAppts->where('appointment_status', 'cancelled')->count();
            $missedCheckIn = $bucketAppts->filter(fn ($a) => $a->appointment_status === 'cancelled' && $a->missed_check_in_at !== null)->count();

            $nonCancelled = $bucketAppts->where('appointment_status', '!=', 'cancelled');
            $outpatient = $nonCancelled->filter(fn ($a) => ($a->service_type ?? 'outpatient') !== 'medical_checkup')->count();
            $medicalCheckup = $nonCancelled->filter(fn ($a) => $a->service_type === 'medical_checkup')->count();
            $completionRate = $nonCancelled->count() > 0 ? (int) round(($completed / $nonCancelled->count()) * 100) : 0;

            $outpatientRevenue = round((float) $bucketPayments
                ->filter(fn ($p) => ($p->appointment?->service_type ?? 'outpatient') !== 'medical_checkup')
                ->sum('payment_amount'), 2);
            $checkupRevenue = round((float) $bucketPayments
                ->filter(fn ($p) => $p->appointment?->service_type === 'medical_checkup')
                ->sum('payment_amount'), 2);

            $uniquePatients = $bucketAppts->pluck('patient_id')
                ->merge($bucketPayments->pluck('appointment.patient_id'))
                ->filter()
                ->unique()
                ->count();

            $slotCounts = $nonCancelled
                ->map(fn ($a) => $a->resolvedSlotWindow())
                ->filter()
                ->countBy()
                ->sortDesc();
            $peakSlot = '—';
            if ($slotCounts->isNotEmpty()) {
                $slotKey = $slotCounts->keys()->first();
                $slotShort = ClinicHours::SLOT_WINDOWS[$slotKey]['short'] ?? $slotKey;
                $peakSlot = "{$slotShort} ({$slotCounts->first()})";
            }

            $doctorStats = [];
            foreach ($bucketAppts as $appt) {
                if (! $appt->doctor) {
                    continue;
                }
                $dId = $appt->doctor->id;
                if (! isset($doctorStats[$dId])) {
                    $doctorStats[$dId] = [
                        'name' => $appt->doctor->doctor_name,
                        'room' => $appt->doctor->room ?? 'Room —',
                        'visits' => 0,
                        'completed' => 0,
                        'revenue' => 0.0,
                    ];
                }
                if ($appt->appointment_status !== 'cancelled') {
                    $doctorStats[$dId]['visits']++;
                }
                if ($appt->appointment_status === 'completed') {
                    $doctorStats[$dId]['completed']++;
                }
            }
            foreach ($bucketPayments as $pay) {
                $doc = $pay->appointment?->doctor;
                if (! $doc) {
                    continue;
                }
                $dId = $doc->id;
                if (! isset($doctorStats[$dId])) {
                    $doctorStats[$dId] = [
                        'name' => $doc->doctor_name,
                        'room' => $doc->room ?? 'Room —',
                        'visits' => 0,
                        'completed' => 0,
                        'revenue' => 0.0,
                    ];
                }
                $doctorStats[$dId]['revenue'] = round($doctorStats[$dId]['revenue'] + (float) $pay->payment_amount, 2);
            }
            $doctorsList = collect($doctorStats)
                ->sortByDesc(fn ($d) => [$d['revenue'], $d['visits']])
                ->take(5)
                ->values()
                ->all();

            $paymentMethods = $bucketPayments
                ->groupBy(fn ($p) => $p->payment_method ?: 'FPX Online Banking')
                ->map(fn ($items, $method) => [
                    'method' => $method,
                    'count' => $items->count(),
                    'amount' => round((float) $items->sum('payment_amount'), 2),
                ])
                ->sortByDesc('amount')
                ->take(4)
                ->values()
                ->all();

            return [
                'key' => $key,
                'label' => $label,
                'date' => $fullDate,
                'transactions' => $transactions,
                'patients' => $uniquePatients,
                'expense_entries' => $bucketExpenses->count(),
                'revenue' => $revenue,
                'expenses' => $expenses,
                'profit' => $profit,
                'margin_pct' => $marginPct,
                'unpaid_amount' => $unpaidAmount,
                'unpaid_count' => $unpaidCount,
                'avg_bill' => $avgBill,
                'top_expense_category' => $topExpenseCategory,
                'total_bookings' => $bucketAppts->count(),
                'completed' => $completed,
                'pending' => $pending,
                'cancelled' => $cancelled,
                'missed_checkin' => $missedCheckIn,
                'outpatient' => $outpatient,
                'medical_checkup' => $medicalCheckup,
                'outpatient_revenue' => $outpatientRevenue,
                'checkup_revenue' => $checkupRevenue,
                'completion_rate' => $completionRate,
                'peak_slot' => $peakSlot,
                'doctors' => $doctorsList,
                'payment_methods' => $paymentMethods,
            ];
        };

        $dailyGraph = collect(range(29, 0))->map(function ($offset) use ($today, $buildBucket) {
            $day = $today->copy()->subDays($offset);
            return $buildBucket($day, $day, $day->toDateString(), $day->format('j'), $day->format('D, d M Y'));
        })->values();

        $weeklyGraph = collect(range(7, 0))->map(function ($weeksAgo) use ($today, $buildBucket) {
            $wStart = $today->copy()->startOfWeek()->subWeeks($weeksAgo);
            $wEnd = $wStart->copy()->endOfWeek();
            if ($wEnd->gt($today)) {
                $wEnd = $today->copy();
            }
            $label = $wStart->format('j M');
            $full = $wStart->format('d M') . ' – ' . $wEnd->format('d M Y');
            return $buildBucket($wStart, $wEnd, $wStart->toDateString(), $label, $full);
        })->values();

        $monthlyGraph = collect(range(11, 0))->map(function ($offset) use ($today, $buildBucket) {
            $mStart = $today->copy()->startOfMonth()->subMonthsNoOverflow($offset);
            $mEnd = $mStart->copy()->endOfMonth();
            return $buildBucket($mStart, $mEnd, $mStart->format('Y-m'), $mStart->format('M'), $mStart->format('F Y'));
        })->values();

        $monthStartStr = $today->copy()->startOfMonth()->toDateString();
        $monthEndStr = $today->copy()->endOfMonth()->toDateString();
        $monthAppointmentsAll = $allRangeAppointments->filter(function ($a) use ($monthStartStr, $monthEndStr) {
            $d = $a->appointment_date?->toDateString();
            return $d !== null && $d >= $monthStartStr && $d <= $monthEndStr;
        });
        $monthPaymentsAll = $allRangePaidPayments->filter(function ($p) use ($monthStartStr, $monthEndStr) {
            $d = $p->payment_date?->toDateString();
            return $d !== null && $d >= $monthStartStr && $d <= $monthEndStr;
        });
        $monthExpensesAll = $allRangeExpenses->filter(function ($e) use ($monthStartStr, $monthEndStr) {
            $d = $e->expense_date?->toDateString();
            return $d !== null && $d >= $monthStartStr && $d <= $monthEndStr;
        });

        $cancelledMonthCount = $monthAppointmentsAll->where('appointment_status', 'cancelled')->count();
        $missedCheckInMonthCount = $monthAppointmentsAll->filter(fn ($a) => $a->appointment_status === 'cancelled' && $a->missed_check_in_at !== null)->count();

        $paymentMethodBreakdownMonth = $monthPaymentsAll
            ->groupBy(fn ($p) => $p->payment_method ?: 'FPX Online Banking')
            ->map(fn ($items, $method) => [
                'method' => $method,
                'count' => $items->count(),
                'amount' => round((float) $items->sum('payment_amount'), 2),
            ])
            ->sortByDesc('amount')
            ->take(6)
            ->values();

        $expenseCategoryBreakdownMonth = $monthExpensesAll
            ->groupBy(fn ($e) => $e->category ?: 'General')
            ->map(fn ($items, $category) => [
                'category' => $category,
                'count' => $items->count(),
                'amount' => round((float) $items->sum('amount'), 2),
            ])
            ->sortByDesc('amount')
            ->take(5)
            ->values();

        $doctorWorkload = Doctor::withCount([
            'appointments as appointments_count' => fn ($query) => $query
                ->whereDate('appointment_date', $today)
                ->whereNotIn('appointment_status', ['cancelled', 'payment_required'])
                ->whereHas('payment', fn ($payment) => $payment->where('payment_status', 'paid')),
            'appointments as completed_today_count' => fn ($query) => $query
                ->whereDate('appointment_date', $today)
                ->where('appointment_status', 'completed'),
        ])
            ->orderBy('id')
            ->take(6)
            ->get()
            ->map(function ($doctor) use ($monthAppointmentsAll, $monthPaymentsAll) {
                $docMonthAppts = $monthAppointmentsAll->where('doctor_id', $doctor->id)->where('appointment_status', '!=', 'cancelled');
                $docMonthCompleted = $docMonthAppts->where('appointment_status', 'completed')->count();
                $doctor->month_visits = $docMonthAppts->count();
                $doctor->month_outpatient = $docMonthAppts->filter(fn ($a) => ($a->service_type ?? 'outpatient') !== 'medical_checkup')->count();
                $doctor->month_checkup = $docMonthAppts->filter(fn ($a) => $a->service_type === 'medical_checkup')->count();
                $doctor->month_revenue = round((float) $monthPaymentsAll->filter(fn ($p) => $p->appointment?->doctor_id === $doctor->id)->sum('payment_amount'), 2);
                $doctor->month_completion_rate = $docMonthAppts->count() > 0 ? (int) round(($docMonthCompleted / $docMonthAppts->count()) * 100) : 0;
                return $doctor;
            });

        return [
            'appointments' => $appointments,
            'payments' => $payments,
            'queues' => $queues,
            'patients' => Patient::orderByDesc('id')->take(8)->get(),
            'paidTotal' => $paidTotal,
            'revenueToday' => $revenueToday,
            'revenueMonth' => $revenueMonth,
            'revenueYear' => $revenueYear,
            'expenseToday' => $expenseToday,
            'expenseMonth' => $expenseMonth,
            'expenseYear' => $expenseYear,
            'expenseTotal' => $expenseTotal,
            'profitToday' => $profitToday,
            'profitMonth' => $profitMonth,
            'profitYear' => $profitYear,
            'lifetimeProfit' => $lifetimeProfit,
            'pendingPaymentTotal' => $pendingPaymentTotal,
            'pendingPaymentCount' => $pendingPaymentCount,
            'revenueChangePercent' => $revenueChangePercent,
            'profitChangePercent' => $profitChangePercent,
            'todayPaymentsCount' => Payment::where('payment_status', 'paid')->whereDate('payment_date', $today)->count(),
            'todayAppointmentsCount' => $todayAppointmentsCount,
            'outpatientTodayCount' => $outpatientTodayCount,
            'medicalCheckupTodayCount' => $medicalCheckupTodayCount,
            'outpatientTotalCount' => Appointment::where('appointment_status', '!=', 'cancelled')->where('service_type', 'outpatient')->count(),
            'medicalCheckupTotalCount' => Appointment::where('appointment_status', '!=', 'cancelled')->where('service_type', 'medical_checkup')->count(),
            'completedTodayCount' => $completedTodayCount,
            'completionRateToday' => $todayAppointmentsCount === 0 ? 0 : (int) round(($completedTodayCount / $todayAppointmentsCount) * 100),
            'activeQueueCount' => $activeQueueCount,
            'consultedTodayCount' => $consultedTodayCount,
            'nowConsulting' => $queues->whereIn('queue_status', ['called', 'in_consultation'])->values(),
            'completedTodayQueues' => ClinicQueue::where('queue_status', 'completed')
                ->whereDate('completed_at', $today)
                ->with(['appointment.patient', 'appointment.doctor', 'appointment.payment'])
                ->orderByDesc('completed_at')
                ->orderByDesc('id')
                ->take(12)
                ->get(),
            'paymentPendingToday' => Appointment::whereDate('appointment_date', $today)
                ->where('appointment_status', 'payment_required')
                ->with(['patient', 'doctor', 'queue', 'payment'])
                ->orderByDesc('updated_at')
                ->take(8)
                ->get(),
            'waitingCount' => $todayQueueCounts->get('waiting', 0),
            'calledCount' => $todayQueueCounts->get('called', 0),
            'inConsultationCount' => $todayQueueCounts->get('in_consultation', 0),
            'awaitingCheckinCount' => $todayQueueCounts->get('awaiting_scan', 0),
            'completedCount' => Appointment::where('appointment_status', 'completed')->count(),
            'patientCount' => Patient::count(),
            'doctorCount' => Doctor::count(),
            'dailyGraph' => $dailyGraph,
            'weeklyGraph' => $weeklyGraph,
            'monthlyGraph' => $monthlyGraph,
            'slotWindows' => ClinicHours::slotWindowSummary($today->toDateString()),
            'cancelledMonthCount' => $cancelledMonthCount,
            'missedCheckInMonthCount' => $missedCheckInMonthCount,
            'paymentMethodBreakdownMonth' => $paymentMethodBreakdownMonth,
            'expenseCategoryBreakdownMonth' => $expenseCategoryBreakdownMonth,
            'graphYear' => $today->year,
            'graphMonth' => $today->format('F'),
            'graphSales' => $dailyGraph->slice(-7)->sum('transactions'),
            'graphPatients' => $dailyGraph->slice(-7)->sum('patients'),
            'graphRevenue' => $dailyGraph->slice(-7)->sum('revenue'),
            'doctorWorkload' => $doctorWorkload,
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

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/') && ! str_contains($currentAvatar, '..')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $ext = strtolower((string) $file->extension());
        abort_unless(in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && @getimagesize($file->getRealPath()) !== false, 422, 'Uploaded avatar must be a valid image file.');
        $filename = 'admin-' . request()->user()->id . '-' . \Illuminate\Support\Str::random(16) . '.' . $ext;
        $file->move($directory, $filename);

        return 'uploads/profiles/' . basename($filename);
    }
}
