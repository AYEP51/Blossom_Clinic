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

    public function patients(Request $request)
    {
        $search = $request->query('search');

        return view('admin.patients.index', [
            'patients' => Patient::with('user')
                ->withCount(['appointments', 'medicalRecords'])
                ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('patient_name', 'like', "%{$search}%")
                        ->orWhere('ic_number', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->orderBy('patient_name')
                ->get(),
            'search' => $search,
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

        return redirect()->route('admin.patients.show', $patient)->with('status', 'Patient account updated successfully.');
    }

    public function destroyPatient(Patient $patient)
    {
        $patient->user?->delete() ?? $patient->delete();

        return redirect()->route('admin.patients.index')->with('status', 'Patient account deleted permanently.');
    }

    public function doctors(Request $request)
    {
        $search = $request->query('search');

        return view('admin.doctors.index', [
            'doctors' => Doctor::with('user')
                ->withCount(['appointments', 'medicalRecords'])
                ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                    $query->where('doctor_name', 'like', "%{$search}%")
                        ->orWhere('specialization', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                }))
                ->orderBy('doctor_name')
                ->get(),
            'search' => $search,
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

        return redirect()->route('admin.doctors.show', $doctor)->with('status', 'Doctor account updated successfully.');
    }

    public function destroyDoctor(Doctor $doctor)
    {
        $doctor->user?->delete() ?? $doctor->delete();

        return redirect()->route('admin.doctors.index')->with('status', 'Doctor account deleted permanently.');
    }

    public function appointments(Request $request)
    {
        $search = $request->query('search');

        return view('admin.appointments.index', [
            'appointments' => Appointment::with(['patient', 'doctor', 'payment', 'queue', 'medicalRecord'])
                ->when($search, function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('appointment_status', 'like', "%{$search}%")
                            ->orWhere('reason', 'like', "%{$search}%")
                            ->orWhere('symptom_details', 'like', "%{$search}%")
                            ->orWhereHas('patient', fn ($patient) => $patient->where('patient_name', 'like', "%{$search}%")->orWhere('ic_number', 'like', "%{$search}%"))
                            ->orWhereHas('doctor', fn ($doctor) => $doctor->where('doctor_name', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('appointment_date')
                ->orderBy('appointment_time')
                ->get(),
            'search' => $search,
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

        $slotTaken = Appointment::where('id', '!=', $appointment->id)
            ->where('appointment_status', '!=', 'cancelled')
            ->whereDate('appointment_date', $validated['appointment_date'])
            ->where('appointment_time', \Carbon\Carbon::parse($validated['appointment_time'])->format('H:i:s'))
            ->exists();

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
            'appointment_status' => $validated['appointment_status'],
            'reason' => $validated['reason'] ?? null,
            'symptom_details' => $symptoms,
        ]);

        $appointment->queue?->update(['room' => $appointment->doctor->room]);

        return redirect()->route('admin.appointments.show', $appointment)->with('status', 'Appointment detail updated successfully.');
    }

    public function destroyAppointment(Appointment $appointment)
    {
        $appointment->delete();

        return redirect()->route('admin.appointments.index')->with('status', 'Appointment detail deleted permanently.');
    }

    public function queue(Request $request)
    {
        $search = $request->query('search');
        $queues = ClinicQueue::with(['appointment.patient', 'appointment.doctor', 'appointment.payment'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('queue_number', 'like', "%{$search}%")
                        ->orWhere('queue_status', 'like', "%{$search}%")
                        ->orWhere('room', 'like', "%{$search}%")
                        ->orWhereHas('appointment.patient', fn ($patient) => $patient->where('patient_name', 'like', "%{$search}%")->orWhere('ic_number', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.doctor', fn ($doctor) => $doctor->where('doctor_name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('check_in_time')
            ->orderBy('id')
            ->get();

        return view('admin.queue.index', [
            'queues' => $queues,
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

        return redirect()->route('admin.queue.index')->with('status', 'Queue detail updated successfully.');
    }

    public function destroyQueue(ClinicQueue $clinicQueue)
    {
        $clinicQueue->delete();

        return redirect()->route('admin.queue.index')->with('status', 'Queue detail deleted permanently.');
    }

    public function payments(Request $request)
    {
        $search = $request->query('search');
        $payments = Payment::with(['appointment.patient', 'appointment.doctor'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('payment_method', 'like', "%{$search}%")
                        ->orWhere('payment_status', 'like', "%{$search}%")
                        ->orWhereHas('appointment.patient', fn ($patient) => $patient->where('patient_name', 'like', "%{$search}%")->orWhere('ic_number', 'like', "%{$search}%"))
                        ->orWhereHas('appointment.doctor', fn ($doctor) => $doctor->where('doctor_name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('payment_date')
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

        return redirect()->route('admin.payments.show', $payment)->with('status', 'Payment record updated successfully.');
    }

    public function destroyPayment(Payment $payment)
    {
        $payment->delete();

        return redirect()->route('admin.payments.index')->with('status', 'Payment record deleted permanently.');
    }

    public function reports()
    {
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
                ->groupBy(fn ($payment) => $payment->appointment->doctor->doctor_name)
                ->map(fn ($items) => $items->sum('payment_amount')),
            'patientsHandledByDoctor' => $appointments
                ->where('appointment_status', 'completed')
                ->groupBy(fn ($appointment) => $appointment->doctor->doctor_name)
                ->map(fn ($items) => $items->count()),
            'completedReports' => $appointments->whereNotNull('medicalRecord'),
            'recentPayments' => $paidPayments->take(8),
        ]);
    }

    public function profile()
    {
        return view('admin.profile', [
            'admin' => request()->user()->adminProfile,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $admin = $request->user()->adminProfile;
        $validated = $request->validate([
            'admin_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('admin_profiles', 'email')->ignore($admin->id), Rule::unique('users', 'email')->ignore($admin->user_id)],
            'phone_number' => ['nullable', 'string', 'max:30'],
        ]);

        $admin->update($validated);
        $admin->user?->update([
            'name' => $validated['admin_name'],
            'email' => $validated['email'],
        ]);

        return back()->with('status', 'Profile updated successfully.');
    }

    private function adminSummaryData(): array
    {
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue'])->orderBy('appointment_date')->orderBy('appointment_time')->get();
        $payments = Payment::with('appointment.patient', 'appointment.doctor')->orderBy('payment_date')->orderBy('id')->get();
        $queues = ClinicQueue::with('appointment.patient', 'appointment.doctor')->orderBy('check_in_time')->orderBy('id')->get();

        return [
            'appointments' => $appointments->take(8),
            'payments' => $payments->take(8),
            'queues' => $queues->take(8),
            'patients' => Patient::orderBy('patient_name')->take(8)->get(),
            'doctors' => Doctor::orderBy('doctor_name')->take(8)->get(),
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
