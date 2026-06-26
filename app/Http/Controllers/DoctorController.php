<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    public function dashboard()
    {
        $doctor = $this->doctor();
        $appointments = $doctor->appointments()
            ->with(['patient', 'payment', 'queue', 'medicalRecord'])
            ->orderBy('appointment_date')
            ->orderBy('appointment_time')
            ->get();

        return view('doctor.dashboard', [
            'doctor' => $doctor,
            'appointments' => $appointments,
            'waitingQueues' => ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient')
                ->orderBy('check_in_time')
                ->get(),
            'todayCompleted' => $appointments->where('appointment_status', 'completed')->count(),
            'todayAppointments' => $appointments->filter(fn ($appointment) => $appointment->appointment_date->isToday())->count(),
            'pendingRecords' => $appointments->filter(fn ($appointment) => in_array($appointment->appointment_status, ['called', 'in_consultation']) || $appointment->queue?->queue_status === 'called')->count(),
        ]);
    }

    public function appointments(Request $request)
    {
        $doctor = $this->doctor();
        $search = $request->query('search');

        return view('doctor.appointments.index', [
            'doctor' => $doctor,
            'appointments' => $doctor->appointments()
                ->with(['patient', 'payment', 'queue', 'medicalRecord'])
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('appointment_status', 'like', "%{$search}%")
                            ->orWhere('reason', 'like', "%{$search}%")
                            ->orWhere('symptom_details', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($patient) => $patient
                                ->where('patient_name', 'like', "%{$search}%")
                                ->orWhere('ic_number', 'like', "%{$search}%")
                                ->orWhere('phone_number', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('appointment_date')
                ->orderBy('appointment_time')
                ->get(),
            'search' => $search,
        ]);
    }

    public function queue(Request $request)
    {
        $doctor = $this->doctor();
        $search = $request->query('search');

        return view('doctor.queue.index', [
            'doctor' => $doctor,
            'waitingQueues' => ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->with('appointment.patient', 'appointment.payment')
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('queue_number', 'like', "%{$search}%")
                            ->orWhere('queue_status', 'like', "%{$search}%")
                            ->orWhereHas('appointment.patient', fn ($patient) => $patient
                                ->where('patient_name', 'like', "%{$search}%")
                                ->orWhere('ic_number', 'like', "%{$search}%")
                                ->orWhere('phone_number', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('check_in_time')
                ->get(),
            'completedToday' => ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
                ->where('queue_status', 'completed')
                ->whereDate('completed_at', today())
                ->count(),
            'search' => $search,
        ]);
    }

    public function records(Request $request)
    {
        $doctor = $this->doctor();
        $search = $request->query('search');

        return view('doctor.records.index', [
            'doctor' => $doctor,
            'records' => $doctor->medicalRecords()
                ->with(['patient', 'appointment.payment', 'appointment.queue'])
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('diagnosis', 'like', "%{$search}%")
                            ->orWhere('medicine', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($patient) => $patient
                                ->where('patient_name', 'like', "%{$search}%")
                                ->orWhere('ic_number', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('record_date')
                ->get(),
            'completedAppointments' => $doctor->appointments()
                ->with(['patient', 'payment', 'queue', 'medicalRecord'])
                ->where('appointment_status', 'completed')
                ->orderBy('appointment_date')
                ->get(),
            'search' => $search,
        ]);
    }

    public function callNext()
    {
        $doctor = $this->doctor();

        $queue = ClinicQueue::whereHas('appointment', fn ($query) => $query->where('doctor_id', $doctor->id))
            ->where('queue_status', 'waiting')
            ->with('appointment')
            ->orderBy('check_in_time')
            ->first();

        if ($queue) {
            $queue->update([
                'queue_status' => 'called',
                'called_at' => now(),
            ]);

            $queue->appointment->update(['appointment_status' => 'in_consultation']);
        }

        return redirect()->route('doctor.queue.index');
    }

    public function complete(Request $request, Appointment $appointment)
    {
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

        $appointment->update(['appointment_status' => 'completed']);
        $appointment->queue?->update([
            'queue_status' => 'completed',
            'completed_at' => now(),
        ]);

        return redirect()->route('doctor.records.index');
    }

    public function profile()
    {
        return view('doctor.profile', [
            'doctor' => $this->doctor(),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $doctor = $this->doctor();
        $validated = $request->validate([
            'doctor_name' => ['required', 'string', 'max:255'],
            'specialization' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('doctors', 'email')->ignore($doctor->id), Rule::unique('users', 'email')->ignore($doctor->user_id)],
            'room' => ['required', 'string', 'max:80'],
        ]);

        $doctor->update($validated);
        $doctor->user?->update([
            'name' => $validated['doctor_name'],
            'email' => $validated['email'],
        ]);

        return back()->with('status', 'Profile updated successfully.');
    }

    private function doctor()
    {
        $doctor = Auth::user()->doctor;

        abort_if(! $doctor, 403);

        return $doctor;
    }
}
