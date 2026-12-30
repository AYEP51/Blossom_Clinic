<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\ClinicQueue;
use App\Models\Doctor;

class QueueProgress
{
    private const MIN_CONSULTATION_MINUTES = 10;
    private const MAX_CONSULTATION_MINUTES = 20;

    public static function clinicRoomBoard(): array
    {
        $doctorRooms = Doctor::whereNotNull('room')
            ->where('room', '!=', '')
            ->orderBy('room')
            ->pluck('room')
            ->map(fn ($r) => trim((string) $r))
            ->filter(fn ($r) => $r !== '')
            ->unique()
            ->values();

        $activeByRoom = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
            ->whereDate('called_at', today())
            ->orderByDesc('called_at')
            ->get(['id', 'queue_number', 'queue_status', 'room', 'called_at'])
            ->filter(fn ($q) => filled($q->room))
            ->unique(fn ($q) => trim((string) $q->room))
            ->keyBy(fn ($q) => trim((string) $q->room));

        $rooms = $doctorRooms
            ->merge($activeByRoom->keys())
            ->map(fn ($r) => trim((string) $r))
            ->filter(fn ($r) => $r !== '')
            ->unique()
            ->sort(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return $rooms->map(function (string $room) use ($activeByRoom) {
            $active = $activeByRoom->get($room);

            return [
                'room' => $room,
                'queue_number' => $active?->queue_number,
                'status' => $active
                    ? ($active->queue_status === 'called' ? 'Called' : 'In consultation')
                    : 'Available',
                'active' => (bool) $active,
            ];
        })->all();
    }

    public static function build(Appointment $appointment): array
    {
        $appointment->loadMissing(['payment', 'queue', 'medicalRecord', 'screening']);

        $now = now();
        $bookingActive = $appointment->appointment_status !== 'cancelled';
        $settled = $appointment->payment?->payment_status === 'paid';
        $queue = $appointment->queue;
        $queueStatus = $queue?->queue_status ?? 'pending_payment';
        $checkedIn = in_array($queueStatus, ['waiting', 'called', 'in_consultation', 'completed'], true);
        $inConsultation = $appointment->appointment_status === 'in_consultation'
            || in_array($queueStatus, ['called', 'in_consultation'], true);
        $consultationComplete = (bool) $appointment->medicalRecord;
        $completed = $appointment->appointment_status === 'completed' && $settled;
        $medicalRecordReady = (bool) $appointment->medicalRecord;
        $symptomCount = count($appointment->symptom_details ?? []);
        $screening = $appointment->screening;

        $nowServing = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
            ->whereDate('called_at', today())
            ->latest('called_at')
            ->first(['id', 'queue_number', 'room', 'check_in_time', 'called_at']);
        $checkedInToday = ClinicQueue::whereDate('check_in_time', today())->count();

        $aheadQueues = collect();
        if ($queue?->check_in_time && $queueStatus === 'waiting') {
            $aheadQueues = ClinicQueue::whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->whereNotNull('check_in_time')
                ->whereDate('check_in_time', today())
                ->where(function ($query) use ($queue) {
                    $query->where('check_in_time', '<', $queue->check_in_time)
                        ->orWhere(function ($query) use ($queue) {
                            $query->where('check_in_time', $queue->check_in_time)
                                ->where('id', '<', $queue->id);
                        });
                })
                ->orderBy('check_in_time')->orderBy('id')
                ->get(['id', 'queue_number', 'queue_status', 'room', 'check_in_time', 'called_at']);
        }
        $patientsAhead = $aheadQueues->count();
        $waitingAhead = $aheadQueues->where('queue_status', 'waiting')->count();
        $consultingAhead = $patientsAhead - $waitingAhead;
        $clinicRooms = self::clinicRoomBoard();
        $consultingNowCount = collect($clinicRooms)->where('active', true)->count();
        $waitingAheadQueues = $aheadQueues
            ->where('queue_status', 'waiting')
            ->values()
            ->map(fn ($ahead, $idx) => [
                'position' => $idx + 1,
                'number' => $ahead->queue_number,
            ])->all();

        $servingPatientAhead = $nowServing && $queue && $nowServing->id !== $queue->id
            && $nowServing->check_in_time && $queue->check_in_time
            && ($nowServing->check_in_time->lt($queue->check_in_time)
                || ($nowServing->check_in_time->equalTo($queue->check_in_time) && $nowServing->id < $queue->id));
        $otherPatientsAhead = max(0, $patientsAhead - ($servingPatientAhead ? 1 : 0));

        $elapsedCurrent = $servingPatientAhead && $nowServing->called_at
            ? max(0, (int) $nowServing->called_at->diffInMinutes($now))
            : 0;
        $minimumWait = $otherPatientsAhead * self::MIN_CONSULTATION_MINUTES
            + ($servingPatientAhead ? max(0, self::MIN_CONSULTATION_MINUTES - $elapsedCurrent) : 0);
        $maximumWait = $otherPatientsAhead * self::MAX_CONSULTATION_MINUTES
            + ($servingPatientAhead ? max(0, self::MAX_CONSULTATION_MINUTES - $elapsedCurrent) : 0);
        $waitRange = $patientsAhead === 0
            ? 'You are next'
            : "About {$minimumWait}–{$maximumWait} min";

        $consultationEta = match (true) {
            ! $bookingActive => 'Booking cancelled',
            $queueStatus === 'awaiting_scan' => 'After QR check-in',
            $consultationComplete => 'Complete',
            $inConsultation => 'In progress · usually 10–20 min',
            default => $waitRange,
        };

        $bookingState = $bookingActive ? 'done' : 'pending';
        $symptomState = $symptomCount > 0 ? 'done' : 'active';
        $queueState = $checkedIn ? 'done' : ($bookingActive ? 'active' : 'pending');
        $vitalsDone = (bool) $appointment->vitals_recorded_at;
        $vitalsState = $vitalsDone ? 'done' : ($checkedIn && ! $consultationComplete ? 'active' : 'pending');

        $tempDone = (bool) ($screening && $screening->hasTemperature());
        $tempState = $tempDone ? 'done' : ($vitalsDone && ! $consultationComplete ? 'active' : 'pending');

        $vitalSignsDone = (bool) ($screening && $screening->hasVitalSignsPanel($appointment->isMedicalCheckup()));
        $vitalSignsState = $vitalSignsDone ? 'done' : ($vitalsDone && ! $consultationComplete ? 'active' : 'pending');

        $bloodTestDone = (bool) ($screening && $screening->hasBloodTest());
        $bloodTestState = $bloodTestDone ? 'done' : ($vitalSignsDone && ! $consultationComplete ? 'active' : 'pending');

        $bpDone = (bool) ($screening && $screening->hasBloodPressure());
        $bpState = $bpDone ? 'done' : ($tempDone && ! $consultationComplete ? 'active' : 'pending');

        $urineDone = (bool) ($screening && $screening->hasUrineTest());
        $urineState = $urineDone ? 'done' : ($bloodTestDone && ! $consultationComplete ? 'active' : 'pending');

        $eyesDone = (bool) ($screening && $screening->hasEyesTest());
        $eyesState = $eyesDone ? 'done' : ($urineDone && ! $consultationComplete ? 'active' : 'pending');

        $colourDone = (bool) ($screening && $screening->hasColourBlindnessTest());
        $colourState = $colourDone ? 'done' : ($eyesDone && ! $consultationComplete ? 'active' : 'pending');

        $eyeTestDone = (bool) ($screening && $screening->hasEyeTestPanel());
        $eyeTestState = $eyeTestDone ? 'done' : ($urineDone && ! $consultationComplete ? 'active' : 'pending');

        $consultationState = $consultationComplete ? 'done' : ($inConsultation ? 'active' : 'pending');
        $medicineState = $consultationComplete ? 'done' : ($inConsultation ? 'active' : 'pending');
        $paymentState = $settled ? 'done' : ($consultationComplete ? 'active' : 'pending');
        $endState = $completed ? 'done' : 'pending';

        if ($appointment->isMedicalCheckup()) {
            $steps = [
                ['key' => 'booking', 'title' => 'Booking', 'icon' => 'calendar-check', 'state' => $bookingState],
                ['key' => 'qr', 'title' => 'QR Check-In', 'icon' => 'scan-line', 'state' => $queueState],
                ['key' => 'measurement', 'title' => 'Measurement', 'icon' => 'ruler', 'state' => $vitalsState],
                ['key' => 'vital_signs', 'title' => 'Vital Signs', 'icon' => 'heart-pulse', 'state' => $vitalSignsState],
                ['key' => 'blood_test', 'title' => 'Blood Test', 'icon' => 'droplets', 'state' => $bloodTestState],
                ['key' => 'urine_test', 'title' => 'Urine Test', 'icon' => 'flask-conical', 'state' => $urineState],
                ['key' => 'eye_test', 'title' => 'Eye Test', 'icon' => 'eye', 'state' => $eyeTestState],
                ['key' => 'consultation', 'title' => 'Consultation', 'icon' => 'stethoscope', 'state' => $consultationState],
                ['key' => 'medication', 'title' => 'Medication', 'icon' => 'pill', 'state' => $medicineState],
                ['key' => 'payment', 'title' => 'Payment', 'icon' => 'credit-card', 'state' => $paymentState],
                ['key' => 'complete', 'title' => 'Complete', 'icon' => 'flag-triangle-right', 'state' => $endState],
            ];
        } else {
            $steps = [
                ['key' => 'booking', 'title' => 'Booking', 'icon' => 'calendar-check', 'state' => $bookingState],
                ['key' => 'qr', 'title' => 'QR Check-In', 'icon' => 'scan-line', 'state' => $queueState],
                ['key' => 'measurement', 'title' => 'Measurement', 'icon' => 'ruler', 'state' => $vitalsState],
                ['key' => 'vital_signs', 'title' => 'Vital Signs', 'icon' => 'heart-pulse', 'state' => $vitalSignsState],
                ['key' => 'consultation', 'title' => 'Consultation', 'icon' => 'stethoscope', 'state' => $consultationState],
                ['key' => 'medication', 'title' => 'Medication', 'icon' => 'pill', 'state' => $medicineState],
                ['key' => 'payment', 'title' => 'Payment', 'icon' => 'credit-card', 'state' => $paymentState],
                ['key' => 'complete', 'title' => 'Complete', 'icon' => 'flag-triangle-right', 'state' => $endState],
            ];
        }

        $progressIndexes = [];
        foreach ($steps as $index => $step) {
            if (in_array($step['state'], ['active', 'done'], true)) {
                $progressIndexes[] = $index;
            }
        }
        $journeyPercent = $progressIndexes
            ? (int) round((max($progressIndexes) / (count($steps) - 1)) * 100)
            : 0;

        return [
            'serviceType' => $appointment->service_type ?? 'outpatient',
            'serviceTypeLabel' => $appointment->serviceTypeLabel(),
            'steps' => $steps,
            'screeningSummary' => $screening?->patientSafeSummary(),
            'paid' => $settled,
            'queueNumber' => $queue?->queue_number,
            'queueStatus' => $queueStatus,
            'checkedInToday' => $checkedInToday,
            'patientsAhead' => $patientsAhead,
            'waitingAhead' => $waitingAhead,
            'consultingAhead' => $consultingAhead,
            'consultingNowCount' => $consultingNowCount,
            'clinicRooms' => $clinicRooms,
            'waitingAheadQueues' => $waitingAheadQueues,
            'aheadQueues' => $aheadQueues->map(fn ($ahead) => [
                'number' => $ahead->queue_number,
                'status' => in_array($ahead->queue_status, ['called', 'in_consultation'], true) ? 'In consultation' : 'Waiting',
                'room' => $ahead->room,
            ])->values()->all(),
            'waitRange' => $waitRange,
            'nowServing' => $nowServing?->queue_number ?? '-',
            'nowServingRoom' => $nowServing?->room,
            'statusText' => match (true) {
                ! $bookingActive => 'Booking cancelled',
                $queueStatus === 'awaiting_scan' => 'Ready for clinic check-in',
                $endState === 'done' => 'Visit complete',
                $medicalRecordReady && ! $settled => 'Consultation complete · payment required',
                $consultationComplete => 'Consultation complete · medicine after payment',
                $inConsultation => 'Consultation in progress',
                default => 'Waiting in queue',
            },
            'bookingState' => $bookingState,
            'bookingDetail' => $bookingActive ? 'Booking confirmed · QR ready' : 'Booking cancelled',
            'bookingEta' => $bookingActive ? 'Confirmed' : 'Cancelled',
            'symptomState' => $symptomState,
            'symptomDetail' => $symptomCount > 0 ? $symptomCount . ' item' . ($symptomCount === 1 ? '' : 's') . ' shared' : 'Pre-check needed',
            'vitalsState' => $vitalsState,
            'vitalsDetail' => match (true) {
                $appointment->vitals_recorded_at && $appointment->weight_kg !== null => 'Height, weight & BMI recorded',
                $appointment->hasPrototypeHeight() => 'Prototype height estimate recorded · weight pending',
                (bool) $appointment->vitals_recorded_at => 'Height recorded · weight pending',
                $inConsultation || $consultationComplete => 'Measurements are not recorded for this visit',
                $checkedIn => 'Complete at the clinic station',
                default => 'Complete when you arrive',
            },
            'vitalsEta' => $appointment->vitals_recorded_at ? 'Recorded' : ($inConsultation || $consultationComplete ? 'Not recorded' : ($checkedIn ? 'At clinic' : 'On arrival')),
            'queueState' => $queueState,
            'queueDetail' => match (true) {
                ! $bookingActive => 'Booking cancelled',
                $queueStatus === 'awaiting_scan' => 'Show your booking QR',
                $queue?->queue_number => 'Queue ' . $queue->queue_number,
                default => 'Queue number pending',
            },
            'queueEta' => match (true) {
                ! $bookingActive => 'Cancelled',
                $queueStatus === 'awaiting_scan' => 'At check-in',
                $queueStatus === 'waiting' => $patientsAhead . ' ahead',
                $inConsultation => 'Your turn',
                $completed => 'Finished',
                default => 'Pending',
            },
            'temperatureState' => $tempState,
            'bloodTestState' => $bloodTestState,
            'bpState' => $bpState,
            'urineState' => $urineState,
            'eyesState' => $eyesState,
            'colourBlindnessState' => $colourState,
            'eyeTestState' => $eyeTestState,
            'vitalSignsState' => $vitalSignsState,
            'consultationState' => $consultationState,
            'consultationDetail' => $consultationComplete ? 'Doctor completed consultation' : ($inConsultation ? 'Doctor is with you' : 'Based on live queue'),
            'paymentState' => $paymentState,
            'paymentDetail' => $settled ? 'Invoice paid' : ($consultationComplete ? 'Invoice ready · pay now' : 'After consultation'),
            'paymentEta' => $settled ? 'Paid' : ($consultationComplete ? 'Pay now' : 'After consultation'),
            'medicineState' => $medicineState,
            'endState' => $endState,
            'endDetail' => $endState === 'done' ? 'Visit complete' : 'After payment',
            'endEta' => $endState === 'done' ? 'Complete' : 'Last checkpoint',
            'journeyPercent' => $journeyPercent,
            'consultationEta' => $consultationEta,
            'queueHint' => match (true) {
                ! $bookingActive => 'This booking was cancelled.',
                $queueStatus === 'awaiting_scan' => 'When you arrive, show your saved QR at the clinic camera. Check-in assigns your queue number.',
                $endState === 'done' => 'Your visit is complete. Your receipt and medical record are ready.',
                $medicalRecordReady && ! $settled => 'Your doctor has completed consultation. Open Payments to settle your invoice.',
                $completed => 'Your consultation is complete. Your medical record is being prepared.',
                $inConsultation => 'The doctor has called your queue number. Your visit is now in consultation.',
                default => $patientsAhead === 0
                    ? ($nowServing ? 'You are next after ' . $nowServing->queue_number . '.' : 'You are up next; no patient is being served right now.')
                    : $patientsAhead . ' patient' . ($patientsAhead === 1 ? '' : 's') . ' ahead. The estimate updates as the doctor calls each next patient.',
            },
        ];
    }
}
