<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PatientController extends Controller
{
    public function dashboard()
    {
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'medicalRecord'])
            ->latest('appointment_date')
            ->latest('appointment_time')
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
        return view('patient.appointments.create', [
            'patient' => $this->patient(),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'symptoms' => ['Fever', 'Cough', 'Sore Throat', 'Headache', 'Muscle Ache', 'Fatigue', 'Nausea', 'Shortness of Breath'],
            'timeSlots' => ['09:00', '09:30', '10:00', '10:30', '11:30', '12:00', '12:30', '15:30', '20:30'],
        ]);
    }

    public function appointments()
    {
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue', 'medicalRecord'])
            ->latest('appointment_date')
            ->latest('appointment_time')
            ->get();

        return view('patient.appointments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'upcomingAppointments' => $appointments->whereNotIn('appointment_status', ['completed', 'cancelled']),
            'completedAppointments' => $appointments->where('appointment_status', 'completed'),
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

        $appointment = Appointment::create([
            'patient_id' => $this->patient()->id,
            'doctor_id' => $validated['doctor_id'],
            'appointment_date' => $validated['appointment_date'],
            'appointment_time' => $validated['appointment_time'],
            'symptom_details' => $validated['symptom_details'],
            'reason' => $validated['reason'] ?? 'Consultation for selected symptoms',
            'appointment_status' => 'payment_required',
        ]);

        $appointment->payment()->create([
            'payment_amount' => 80.00,
            'payment_method' => 'FPX',
            'payment_status' => 'pending',
        ]);

        $appointment->queue()->create([
            'queue_status' => 'pending_payment',
            'qr_code' => 'BC-' . Str::upper(Str::random(10)),
            'room' => $appointment->doctor->room,
        ]);

        return redirect()->route('patient.payment', $appointment);
    }

    public function payment(Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        return view('patient.payment', [
            'patient' => $this->patient(),
            'appointment' => $appointment->load(['doctor', 'payment', 'queue']),
            'nowServing' => ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
                ->latest('called_at')
                ->value('queue_number') ?? 'A 003',
        ]);
    }

    public function payments()
    {
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue'])
            ->latest('appointment_date')
            ->get();

        return view('patient.payments.index', [
            'patient' => $patient,
            'appointments' => $appointments,
            'payments' => Payment::whereHas('appointment', fn ($query) => $query->where('patient_id', $patient->id))
                ->with('appointment.doctor')
                ->latest()
                ->get(),
            'paidTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment?->payment_status === 'paid')->sum('payment_amount'),
            'pendingTotal' => $appointments->pluck('payment')->filter(fn ($payment) => $payment && $payment->payment_status !== 'paid')->sum('payment_amount'),
        ]);
    }

    public function pay(Request $request, Appointment $appointment)
    {
        $this->authorizePatientAppointment($appointment);

        $validated = $request->validate([
            'payment_method' => ['required', 'string', 'max:50'],
        ]);

        $appointment->payment()->update([
            'payment_method' => $validated['payment_method'],
            'payment_status' => 'paid',
            'payment_date' => now(),
        ]);

        $appointment->update(['appointment_status' => 'awaiting_qr_scan']);
        $appointment->queue()->update(['queue_status' => 'awaiting_scan']);

        return redirect()->route('patient.queue.activation', $appointment);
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
            'queue_number' => $queue->queue_number ?? $this->nextQueueNumber(),
            'queue_status' => 'waiting',
            'check_in_time' => now(),
            'room' => $appointment->doctor->room,
        ]);

        $appointment->update(['appointment_status' => 'waiting']);

        return redirect()->route('patient.queue.status', $appointment);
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

    public function queue()
    {
        $patient = $this->patient();
        $appointments = $patient->appointments()
            ->with(['doctor', 'payment', 'queue'])
            ->latest('appointment_date')
            ->latest('appointment_time')
            ->get();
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
        ]);
    }

    public function history()
    {
        return view('patient.history', [
            'patient' => $this->patient(),
            'appointments' => $this->patient()->appointments()
                ->with(['doctor', 'payment', 'queue', 'medicalRecord'])
                ->latest('appointment_date')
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

    public function records()
    {
        $patient = $this->patient();

        return view('patient.records.index', [
            'patient' => $patient,
            'records' => $patient->medicalRecords()
                ->with(['doctor', 'appointment.payment', 'appointment.queue'])
                ->latest('record_date')
                ->get(),
        ]);
    }

    public function menu()
    {
        return view('patient.menu', [
            'patient' => $this->patient(),
            'doctors' => Doctor::orderBy('doctor_name')->get(),
            'services' => [
                ['name' => 'General Consultation', 'room' => 'Room 2', 'fee' => 80.00, 'duration' => '20 min'],
                ['name' => 'Symptom Pre-Check', 'room' => 'Online', 'fee' => 0.00, 'duration' => '5 min'],
                ['name' => 'Follow-Up Review', 'room' => 'Room 5', 'fee' => 60.00, 'duration' => '15 min'],
                ['name' => 'Pharmacy Collection', 'room' => 'Room 12', 'fee' => 0.00, 'duration' => '10 min'],
            ],
            'announcements' => [
                'Scan the physical clinic QR code after payment to activate your queue number.',
                'Please arrive 15 minutes before your appointment time.',
                'Medication collection is handled at Room 12 after consultation.',
            ],
        ]);
    }

    public function profile()
    {
        return view('patient.profile', [
            'patient' => $this->patient(),
        ]);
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

    private function nextQueueNumber(): string
    {
        $maxNumber = ClinicQueue::whereDate('check_in_time', today())
            ->whereNotNull('queue_number')
            ->pluck('queue_number')
            ->map(fn ($number) => (int) preg_replace('/\D+/', '', $number))
            ->max() ?? 0;

        return 'A ' . str_pad((string) ($maxNumber + 1), 3, '0', STR_PAD_LEFT);
    }
}
