<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Payment;

class AdminController extends Controller
{
    public function dashboard()
    {
        $appointments = Appointment::with(['patient', 'doctor', 'payment', 'queue'])->latest()->get();
        $payments = Payment::with('appointment.patient')->latest()->get();
        $queues = ClinicQueue::with('appointment.patient', 'appointment.doctor')->latest()->get();

        return view('admin.dashboard', [
            'appointments' => $appointments,
            'payments' => $payments,
            'queues' => $queues,
            'patients' => Patient::latest()->get(),
            'doctors' => Doctor::latest()->get(),
            'paidTotal' => $payments->where('payment_status', 'paid')->sum('payment_amount'),
            'waitingCount' => $queues->whereIn('queue_status', ['waiting', 'called', 'in_consultation'])->count(),
            'completedCount' => $appointments->where('appointment_status', 'completed')->count(),
        ]);
    }
}
