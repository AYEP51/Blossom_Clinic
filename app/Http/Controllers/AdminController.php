<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_if($request->user()?->role !== 'admin', 403);

            return $next($request);
        });
    }

    public function dashboard()
    {
        return view('admin.dashboard', $this->adminSummaryData());
    }

    public function patients()
    {
        return view('admin.patients.index', [
            'patients' => Patient::with('user')->withCount(['appointments', 'medicalRecords'])->latest()->get(),
        ]);
    }

    public function showPatient(Patient $patient)
    {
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

        return redirect()->route('admin.patients.show', $patient);
    }

    public function destroyPatient(Patient $patient)
    {
        $patient->user?->delete() ?? $patient->delete();

        return redirect()->route('admin.patients.index');
    }

    public function doctors()
    {
        return view('admin.doctors.index', [
            'doctors' => Doctor::with('user')->withCount(['appointments', 'medicalRecords'])->latest()->get(),
        ]);
    }

    public function showDoctor(Doctor $doctor)
    {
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

        return redirect()->route('admin.doctors.show', $doctor);
    }

    public function destroyDoctor(Doctor $doctor)
    {
        $doctor->user?->delete() ?? $doctor->delete();

        return redirect()->route('admin.doctors.index');
    }

    public function appointments()
    {
        return view('admin.appointments.index', [
            'appointments' => Appointment::with(['patient', 'doctor', 'payment', 'queue', 'medicalRecord'])
                ->latest('appointment_date')
                ->latest('appointment_time')
                ->get(),
        ]);
    }

    public function showAppointment(Appointment $appointment)
    {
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
            'statuses' => ['payment_required', 'paid', 'awaiting_qr_scan', 'waiting', 'in_consultation', 'completed', 'cancelled'],
        ]);
    }

    public function updateAppointment(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'doctor_id' => ['required', 'exists:doctors,id'],
            'appointment_date' => ['required', 'date'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'appointment_status' => ['required', Rule::in(['payment_required', 'paid', 'awaiting_qr_scan', 'waiting', 'in_consultation', 'completed', 'cancelled'])],
            'reason' => ['nullable', 'string', 'max:255'],
            'symptom_details' => ['nullable', 'string'],
        ]);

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
            'appointment_status' => $validated['appointment_status'],
            'reason' => $validated['reason'] ?? null,
            'symptom_details' => $symptoms,
        ]);

        $appointment->queue?->update(['room' => $appointment->doctor->room]);

        return redirect()->route('admin.appointments.show', $appointment);
    }

    public function destroyAppointment(Appointment $appointment)
    {
        $appointment->delete();

        return redirect()->route('admin.appointments.index');
    }

    public function queue()
    {
        $queues = ClinicQueue::with(['appointment.patient', 'appointment.doctor', 'appointment.payment'])
            ->latest('check_in_time')
            ->get();

        return view('admin.queue.index', [
            'queues' => $queues,
            'waitingCount' => $queues->where('queue_status', 'waiting')->count(),
            'calledCount' => $queues->where('queue_status', 'called')->count(),
            'completedCount' => $queues->where('queue_status', 'completed')->count(),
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
        $validated = $request->validate([
            'queue_number' => ['nullable', 'string', 'max:20'],
            'queue_status' => ['required', Rule::in(['pending_payment', 'awaiting_scan', 'waiting', 'called', 'in_consultation', 'completed'])],
            'room' => ['required', 'string', 'max:80'],
        ]);

        $clinicQueue->update($validated);

        return redirect()->route('admin.queue.index');
    }

    public function destroyQueue(ClinicQueue $clinicQueue)
    {
        $clinicQueue->delete();

        return redirect()->route('admin.queue.index');
    }

    public function payments()
    {
        $payments = Payment::with(['appointment.patient', 'appointment.doctor'])
            ->latest('payment_date')
            ->latest()
            ->get();

        return view('admin.payments.index', [
            'payments' => $payments,
            'paidTotal' => $payments->where('payment_status', 'paid')->sum('payment_amount'),
            'pendingTotal' => $payments->where('payment_status', 'pending')->sum('payment_amount'),
            'failedTotal' => $payments->where('payment_status', 'failed')->sum('payment_amount'),
        ]);
    }

    public function showPayment(Payment $payment)
    {
        return view('admin.payments.show', [
            'payment' => $payment->load(['appointment.patient', 'appointment.doctor', 'appointment.queue']),
        ]);
    }

    public function editPayment(Payment $payment)
    {
        return view('admin.payments.edit', [
            'payment' => $payment->load(['appointment.patient', 'appointment.doctor']),
            'statuses' => ['pending', 'paid', 'failed', 'refunded'],
            'methods' => ['FPX', 'Touch n Go', 'Boost', 'GrabPay', 'Cash'],
        ]);
    }

    public function updatePayment(Request $request, Payment $payment)
    {
        $validated = $request->validate([
            'payment_amount' => ['required', 'numeric', 'min:0'],
            'payment_method' => ['required', 'string', 'max:80'],
            'payment_status' => ['required', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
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
            $payment->appointment->update(['appointment_status' => 'awaiting_qr_scan']);
            $payment->appointment->queue?->update(['queue_status' => 'awaiting_scan']);
        }

        return redirect()->route('admin.payments.show', $payment);
    }

    public function destroyPayment(Payment $payment)
    {
        $payment->delete();

        return redirect()->route('admin.payments.index');
    }

    public function reports()
    {
        $paidPayments = Payment::where('payment_status', 'paid')
            ->with(['appointment.patient', 'appointment.doctor'])
            ->get();
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'medicalRecord'])->get();

        return view('admin.reports.index', [
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'paymentByDoctor' => $paidPayments
                ->groupBy(fn ($payment) => $payment->appointment->doctor->doctor_name)
                ->map(fn ($items) => $items->sum('payment_amount')),
            'patientsHandledByDoctor' => $appointments
                ->where('appointment_status', 'completed')
                ->groupBy(fn ($appointment) => $appointment->doctor->doctor_name)
                ->map(fn ($items) => $items->count()),
            'completedReports' => $appointments->whereNotNull('medicalRecord'),
            'recentPayments' => $paidPayments->sortByDesc('payment_date')->take(8),
        ]);
    }

    private function adminSummaryData(): array
    {
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue'])->latest()->get();
        $payments = Payment::with('appointment.patient', 'appointment.doctor')->latest()->get();
        $queues = ClinicQueue::with('appointment.patient', 'appointment.doctor')->latest()->get();

        return [
            'appointments' => $appointments->take(8),
            'payments' => $payments->take(8),
            'queues' => $queues->take(8),
            'patients' => Patient::latest()->take(8)->get(),
            'doctors' => Doctor::latest()->take(8)->get(),
            'paidTotal' => $payments->where('payment_status', 'paid')->sum('payment_amount'),
            'incomeToday' => Payment::where('payment_status', 'paid')->whereDate('payment_date', today())->sum('payment_amount'),
            'incomeMonth' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->whereMonth('payment_date', today()->month)->sum('payment_amount'),
            'incomeYear' => Payment::where('payment_status', 'paid')->whereYear('payment_date', today()->year)->sum('payment_amount'),
            'waitingCount' => $queues->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])->count(),
            'completedCount' => $appointments->where('appointment_status', 'completed')->count(),
            'patientCount' => Patient::count(),
            'doctorCount' => Doctor::count(),
        ];
    }
}
