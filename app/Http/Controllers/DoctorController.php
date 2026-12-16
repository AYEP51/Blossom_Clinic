<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Services\ClinicNoShowService;
use App\Support\ClinicInputRules;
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
        $appointments = $doctor->appointments()
            ->with(['patient', 'payment', 'queue', 'medicalRecord', 'screening'])
            ->orderByDesc('appointment_date')
            ->orderByDesc('appointment_time')->orderByDesc('id')
            ->get();
        $todayAppointments = $appointments->filter(fn ($appointment) => $appointment->appointment_date->isToday()
            && $appointment->appointment_status !== 'cancelled');
        $waitingQueues = ClinicQueue::whereHas('appointment', fn ($query) => $query
                ->whereDate('appointment_date', today())
                ->where(function ($query) use ($doctor) {
                    $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
                }))
            ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
            ->with('appointment.patient', 'appointment.payment', 'appointment.screening')
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();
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
        $consultationDurations = $completedToday
            ->map(fn ($appointment) => $appointment->queue?->called_at && $appointment->queue?->completed_at
                ? $appointment->queue->called_at->diffInMinutes($appointment->queue->completed_at)
                : null)
            ->filter(fn ($minutes) => $minutes !== null && $minutes >= 0);

        return view('doctor.dashboard', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'waitingQueues' => $filteredWaitingQueues,
            'outpatientQueues' => $waitingQueues->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === 'outpatient')->values(),
            'checkupQueues' => $waitingQueues->filter(fn ($q) => $q->appointment->service_type === 'medical_checkup')->values(),
            'outpatientWaitingCount' => $outpatientWaitingCount,
            'checkupWaitingCount' => $checkupWaitingCount,
            'serviceType' => $serviceType,
            'activeConsultation' => $activeConsultation,
            'nextPatient' => $nextPatient,
            'todayCompleted' => $completedToday->count(),
            'todayAppointments' => $todayAppointments->count(),
            'activeConsultationCount' => $waitingQueues->whereIn('queue_status', ['called', 'in_consultation'])->count(),
            'averageConsultationMinutes' => $consultationDurations->isEmpty() ? null : round($consultationDurations->avg(), 1),
            'pendingRecords' => $todayAppointments->filter(fn ($appointment) => in_array($appointment->appointment_status, ['called', 'in_consultation']) || $appointment->queue?->queue_status === 'called')->count(),
        ]);
    }

    public function appointments(Request $request)
    {
        // Appointment list: supports filtering by Outpatient / Medical Checkup and groups by patient + visit type or search.
        $doctor = $this->doctor();
        $search = trim((string) $request->query('search'));
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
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
            ->get();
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
        ]);
    }

    public function queue(Request $request)
    {
        // Patient queue page: separates Outpatient vs Medical Checkup queues cleanly in FCFS order.
        $doctor = $this->doctor();
        $search = $request->query('search');
        $serviceType = in_array($request->query('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->query('service_type')
            : null;

        $allWaiting = ClinicQueue::whereHas('appointment', fn ($query) => $query
                ->whereDate('appointment_date', today())
                ->where(function ($query) use ($doctor) {
                    $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
                }))
            ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
            ->with('appointment.patient', 'appointment.payment', 'appointment.screening')
            ->tap(fn ($query) => $this->applyQueueSearch($query, $search))
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();

        $waitingQueues = $serviceType
            ? $allWaiting->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === $serviceType)->values()
            : $allWaiting;

        return view('doctor.queue.index', [
            'doctor' => $doctor,
            'waitingQueues' => $waitingQueues,
            'outpatientQueues' => $allWaiting->filter(fn ($q) => ($q->appointment->service_type ?? 'outpatient') === 'outpatient')->values(),
            'checkupQueues' => $allWaiting->filter(fn ($q) => $q->appointment->service_type === 'medical_checkup')->values(),
            'serviceType' => $serviceType,
            'completedQueues' => ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->where('doctor_id', $doctor->id)
                    ->when($serviceType, fn ($q) => $q->where('service_type', $serviceType)))
                ->where('queue_status', 'completed')
                ->whereDate('completed_at', today())
                ->with('appointment.patient', 'appointment.payment', 'appointment.medicalRecord', 'appointment.screening')
                ->tap(fn ($query) => $this->applyQueueSearch($query, $search))
                ->orderByDesc('completed_at')
                ->get(),
            'completedToday' => ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->where('queue_status', 'completed')
                ->whereDate('completed_at', today())
                ->count(),
            'search' => $search,
        ]);
    }

    public function queueDetail(ClinicQueue $clinicQueue)
    {
        // Queue detail page: opens the medicine, fee, screening review, and consultation form for one patient.
        $doctor = $this->doctor();
        $clinicQueue->load(['appointment.patient', 'appointment.payment', 'appointment.medicalRecord', 'appointment.screening']);

        abort_if($clinicQueue->appointment->doctor_id && $clinicQueue->appointment->doctor_id !== $doctor->id, 403);

        return view('doctor.queue.show', [
            'doctor' => $doctor,
            'queue' => $clinicQueue,
            'appointment' => $clinicQueue->appointment,
            'record' => $clinicQueue->appointment->medicalRecord,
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
        // Print report function: shows one patient report in detailed invoice layout (Doctor view).
        $this->authorizeDoctorReport($appointment);

        return view('admin.reports.print', [
            'appointments' => collect([$appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue'])]),
            'single' => true,
            'viewerRole' => 'doctor',
            'backRoute' => route('doctor.records.index'),
        ]);
    }

    public function downloadRecord(Appointment $appointment)
    {
        // Download report function: downloads one patient report as an HTML invoice file (Doctor view).
        $this->authorizeDoctorReport($appointment);
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord', 'screening.recorder', 'queue']);

        $filename = 'blossom-report-' . str($appointment->patient->patient_name)->slug() . '-' . $appointment->appointment_date->format('Y-m-d') . '.html';
        $html = view('admin.reports.print', [
            'appointments' => collect([$appointment]),
            'single' => true,
            'download' => true,
            'viewerRole' => 'doctor',
        ])->render();

        return response($html)
            ->header('Content-Type', 'text/html')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    public function callNext(Request $request)
    {
        // Call next patient: assigns the next waiting queue (FCFS, optionally filtered by visit type) and opens its area.
        $doctor = $this->doctor();
        $serviceType = in_array($request->input('service_type'), ['outpatient', 'medical_checkup'], true)
            ? $request->input('service_type')
            : null;

        $result = DB::transaction(function () use ($doctor, $serviceType) {
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();

            $hasActiveConsultation = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', today())
                    ->where('doctor_id', $doctor->id))
                ->exists();

            if ($hasActiveConsultation) {
                return ['status' => 'active'];
            }

            $queue = ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', today())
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
                ->first();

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

        $validated = $request->validate([
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['required', 'string'],
            'medicine' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'prescription_record' => ['nullable', 'string'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'follow_up_date' => ['nullable', 'date'],
            'follow_up_at' => ['nullable', 'date'],
        ]);

        abort_unless(in_array($appointment->queue?->queue_status, ['called', 'in_consultation']), 409, 'Call this patient before completing consultation.');
        DB::transaction(function () use ($appointment, $validated, $doctor) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            $defaultFee = $appointment->isMedicalCheckup() ? 150.00 : 80.00;
            $fee = isset($validated['consultation_fee']) && $validated['consultation_fee'] !== ''
                ? round((float) $validated['consultation_fee'], 2)
                : $defaultFee;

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
        return redirect()->route('doctor.queue.index')->with('status', 'Consultation and invoice fee saved. The patient can now pay their invoice.');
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
        $validated = $request->validate([
            'doctor_name' => ['required', ...ClinicInputRules::fullName()],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', ...ClinicInputRules::phoneForUpdate($request->input('phone_number'), $doctor->phone_number)],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor->id), Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'room' => ['required', 'string', 'max:80'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::min(8)->letters()->numbers()->symbols()],
        ], ClinicInputRules::messages());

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
        $userData = [
            'name' => $validated['doctor_name'],
            'email' => $validated['email'],
        ];

        if ($password) {
            $userData['password'] = Hash::make($password);
        }

        $doctor->user?->update($userData);

        return back()->with('status', 'Profile updated successfully.');
    }

    private function doctor()
    {
        $doctor = Auth::user()->doctor;

        abort_if(! $doctor, 403);

        return $doctor;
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

        if ($currentAvatar && str_starts_with($currentAvatar, 'uploads/profiles/')) {
            File::delete(public_path($currentAvatar));
        }

        $file = $request->file('avatar');
        $filename = 'doctor-' . $this->doctor()->id . '-' . time() . '.' . $file->extension();
        $file->move($directory, $filename);

        return 'uploads/profiles/' . $filename;
    }

    private function idSearch(?string $search): ?string
    {
        // ID search helper: converts search text like #1 into patient ID 1.
        $id = ltrim(trim((string) $search), '#');

        return ctype_digit($id) ? $id : null;
    }
}
