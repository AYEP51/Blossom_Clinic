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
    public function dashboard()
    {
        // Doctor dashboard: focuses the doctor's active consultation and next checked-in patient.
        app(ClinicNoShowService::class)->expireDue();
        $doctor = $this->doctor();
        $appointments = $doctor->appointments()
            ->with(['patient', 'payment', 'queue', 'medicalRecord'])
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
            ->with('appointment.patient', 'appointment.payment')
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();
        $activeConsultation = $waitingQueues->first(fn ($queue) => $queue->queue_status === 'in_consultation')
            ?? $waitingQueues->first(fn ($queue) => $queue->queue_status === 'called');
        $nextPatient = $waitingQueues->first(fn ($queue) => $queue->queue_status === 'waiting');
        $completedToday = $todayAppointments->filter(fn ($appointment) => $appointment->appointment_status === 'completed');
        $consultationDurations = $completedToday
            ->map(fn ($appointment) => $appointment->queue?->called_at && $appointment->queue?->completed_at
                ? $appointment->queue->called_at->diffInMinutes($appointment->queue->completed_at)
                : null)
            ->filter(fn ($minutes) => $minutes !== null && $minutes >= 0);

        return view('doctor.dashboard', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'waitingQueues' => $waitingQueues,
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
        // Appointment list: groups appointment records by patient ID.
        $doctor = $this->doctor();
        $search = trim((string) $request->query('search'));
        $appointments = Appointment::query()
            ->with(['patient', 'payment', 'queue', 'medicalRecord'])
            ->where(function ($query) use ($doctor) {
                $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
            })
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
        ]);
    }

    public function queue(Request $request)
    {
        // Patient queue page: separates waiting/called patients and completed patients.
        $doctor = $this->doctor();
        $search = $request->query('search');

        return view('doctor.queue.index', [
            'doctor' => $doctor,
            'waitingQueues' => ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', today())
                    ->where(function ($query) use ($doctor) {
                        $query->whereNull('doctor_id')->orWhere('doctor_id', $doctor->id);
                    }))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient', 'appointment.payment')
                ->tap(fn ($query) => $this->applyQueueSearch($query, $search))
                ->orderBy('check_in_time')
                ->get(),
            'completedQueues' => ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->where('queue_status', 'completed')
                ->whereDate('completed_at', today())
                ->with('appointment.patient', 'appointment.payment', 'appointment.medicalRecord')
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
        // Queue detail page: opens the medicine and consultation form for one patient.
        $doctor = $this->doctor();
        $clinicQueue->load(['appointment.patient', 'appointment.payment', 'appointment.medicalRecord']);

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
        // History report page: lists completed consultation records for this doctor.
        $doctor = $this->doctor();
        $search = trim((string) $request->query('search'));

        return view('doctor.records.index', [
            'doctor' => $doctor,
            'records' => $doctor->medicalRecords()
                ->with(['patient', 'appointment.payment', 'appointment.queue'])
                ->tap(fn ($query) => $this->applyRecordSearch($query, $search))
                ->orderByDesc('record_date')->orderByDesc('id')
                ->get(),
            'completedAppointments' => $doctor->appointments()
                ->with(['patient', 'payment', 'queue', 'medicalRecord'])
                ->where('appointment_status', 'completed')
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')->orderByDesc('id')
                ->get(),
            'search' => $search,
        ]);
    }

    public function printRecord(Appointment $appointment)
    {
        // Print report function: shows one patient report in printable layout.
        $this->authorizeDoctorReport($appointment);

        return view('admin.reports.print', [
            'appointments' => collect([$appointment->load(['patient', 'doctor', 'payment', 'medicalRecord'])]),
            'single' => true,
            'backRoute' => route('doctor.records.index'),
        ]);
    }

    public function downloadRecord(Appointment $appointment)
    {
        // Download report function: downloads one patient report as an HTML file.
        $this->authorizeDoctorReport($appointment);
        $appointment->load(['patient', 'doctor', 'payment', 'medicalRecord']);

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

    public function callNext()
    {
        // Call next patient: assigns the next waiting queue to this doctor and room.
        $doctor = $this->doctor();
        $outcome = DB::transaction(function () use ($doctor) {
            // Serialize this doctor's Next action so two clicks cannot open two consultations.
            Doctor::whereKey($doctor->id)->lockForUpdate()->first();

            $hasActiveConsultation = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', today())
                    ->where('doctor_id', $doctor->id))
                ->exists();

            if ($hasActiveConsultation) {
                return 'active';
            }

            $queue = ClinicQueue::whereHas('appointment', fn ($query) => $query
                    ->whereDate('appointment_date', today())
                    ->where('appointment_status', '!=', 'cancelled')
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
                return 'empty';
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

            return 'called';
        });

        $redirect = redirect()->route('doctor.queue.index');
        if ($outcome === 'active') {
            return $redirect->with('status', 'Complete your current consultation before calling the next patient.');
        }

        return $outcome === 'empty'
            ? $redirect->with('status', 'There are no checked-in patients waiting right now.')
            : $redirect;
    }

    public function complete(Request $request, Appointment $appointment)
    {
        // Complete consultation: saves diagnosis, treatment, medicine, and report.
        $doctor = $this->doctor();

        abort_if($appointment->doctor_id !== $doctor->id, 403);

        $validated = $request->validate([
            'diagnosis' => ['required', 'string', 'max:255'],
            'treatment' => ['required', 'string'],
            'medicine' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'prescription_record' => ['nullable', 'string'],
            'follow_up_at' => ['nullable', 'date'],
        ]);

        abort_unless(in_array($appointment->queue?->queue_status, ['called', 'in_consultation']), 409, 'Call this patient before completing consultation.');
        DB::transaction(function () use ($appointment, $validated, $doctor) {
        $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
        $appointment->medicalRecord()->updateOrCreate(
            ['appointment_id' => $appointment->id],
            [
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $doctor->id,
                'diagnosis' => $validated['diagnosis'],
                'treatment' => $validated['treatment'],
                'medicine' => $validated['medicine'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'prescription_record' => $validated['prescription_record'] ?? null,
                'follow_up_at' => $validated['follow_up_at'] ?? null,
                'record_date' => today(),
            ]
        );

                $invoice = $appointment->payment()->firstOrCreate(['appointment_id' => $appointment->id], [
            'payment_amount' => 80, 'payment_method' => 'FPX Online Banking', 'payment_status' => 'pending',
        ]);
        $appointment->update(['appointment_status' => $invoice->payment_status === 'paid' ? 'completed' : 'payment_required']);
        $appointment->queue?->update([
            'queue_status' => 'completed',
            'completed_at' => now(),
        ]);

        });
        return redirect()->route('doctor.queue.index')->with('status', 'Consultation saved. The patient can now pay their invoice.');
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
