<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\ClinicQueue;

class QueueProgress
{
    private const MINUTES_PER_CONSULTATION = 10;

    public static function build(Appointment $appointment): array
    {
        $appointment->loadMissing(['payment', 'queue', 'medicalRecord']);

        $now = now();
        $paid = $appointment->payment?->payment_status === 'paid';
        $queue = $appointment->queue;
        $queueStatus = $queue?->queue_status ?? 'pending_payment';
        $checkedIn = in_array($queueStatus, ['waiting', 'called', 'in_consultation', 'completed'], true);
        $inConsultation = $appointment->appointment_status === 'in_consultation'
            || in_array($queueStatus, ['called', 'in_consultation'], true);
        $completed = $appointment->appointment_status === 'completed' || $queueStatus === 'completed';
        $medicalRecordReady = (bool) $appointment->medicalRecord;
        $symptomCount = count($appointment->symptom_details ?? []);

        $nowServing = ClinicQueue::whereIn('queue_status', ['called', 'in_consultation'])
            ->whereDate('called_at', today())
            ->latest('called_at')
            ->first(['id', 'queue_number', 'room', 'check_in_time', 'called_at']);

        $patientsAhead = 0;
        if ($queue?->check_in_time && $queueStatus === 'waiting') {
            $patientsAhead = ClinicQueue::whereIn('queue_status', ['waiting', 'called', 'in_consultation'])
                ->whereNotNull('check_in_time')
                ->whereDate('check_in_time', today())
                ->where(function ($query) use ($queue) {
                    $query->where('check_in_time', '<', $queue->check_in_time)
                        ->orWhere(function ($query) use ($queue) {
                            $query->where('check_in_time', $queue->check_in_time)
                                ->where('id', '<', $queue->id);
                        });
                })
                ->count();
        }

        $servingPatientAhead = $nowServing && $queue && $nowServing->id !== $queue->id
            && $nowServing->check_in_time && $queue->check_in_time
            && ($nowServing->check_in_time->lt($queue->check_in_time)
                || ($nowServing->check_in_time->equalTo($queue->check_in_time) && $nowServing->id < $queue->id));
        $otherPatientsAhead = max(0, $patientsAhead - ($servingPatientAhead ? 1 : 0));

        $predictedConsultationStart = $now->copy();
        if ($servingPatientAhead && $nowServing->called_at) {
            $currentTurnEndsAt = $nowServing->called_at->copy()->addMinutes(self::MINUTES_PER_CONSULTATION);
            if ($currentTurnEndsAt->isAfter($predictedConsultationStart)) {
                $predictedConsultationStart = $currentTurnEndsAt;
            }
        }
        $predictedConsultationStart->addMinutes($otherPatientsAhead * self::MINUTES_PER_CONSULTATION);

        if (! $paid) {
            $consultationEta = 'After payment and check-in';
            $medicineEta = 'After consultation';
        } elseif ($queueStatus === 'awaiting_scan') {
            $consultationEta = 'After QR check-in';
            $medicineEta = 'After consultation';
        } elseif ($completed) {
            $consultationEta = 'Complete';
            $medicineEta = $medicalRecordReady ? 'Ready now' : 'Preparing your record';
        } elseif ($inConsultation) {
            $consultationEta = 'In progress';
            $expectedMedicineAt = $queue?->called_at?->copy()->addMinutes(self::MINUTES_PER_CONSULTATION);
            $medicineEta = $medicalRecordReady
                ? 'Ready now'
                : ($expectedMedicineAt && $expectedMedicineAt->isFuture()
                    ? 'Estimated ' . $expectedMedicineAt->format('h:i A')
                    : 'After your consultation');
        } else {
            $minutesToConsultation = max(0, (int) ceil($now->diffInSeconds($predictedConsultationStart, false) / 60));
            $consultationEta = $minutesToConsultation === 0
                ? ($nowServing ? 'Next after ' . $nowServing->queue_number : 'You are up next')
                : 'About ' . $minutesToConsultation . ' min · ' . $predictedConsultationStart->format('h:i A');

            $predictedMedicineAt = $predictedConsultationStart->copy()->addMinutes(self::MINUTES_PER_CONSULTATION);
            $minutesToMedicine = max(0, (int) ceil($now->diffInSeconds($predictedMedicineAt, false) / 60));
            $medicineEta = $medicalRecordReady
                ? 'Ready now'
                : ($minutesToMedicine > 0
                    ? 'About ' . $minutesToMedicine . ' min · ' . $predictedMedicineAt->format('h:i A')
                    : 'After your consultation');
        }

        $bookingState = $paid ? 'done' : 'active';
        $symptomState = $symptomCount > 0 ? 'done' : 'active';
        $vitalsState = ! $paid ? 'upcoming' : ($inConsultation || $completed ? 'pending' : ($checkedIn ? 'active' : 'upcoming'));
        $queueState = ! $paid ? 'upcoming' : ($checkedIn ? 'done' : 'active');
        $consultationState = $completed ? 'done' : ($inConsultation ? 'active' : 'upcoming');
        $medicineState = $medicalRecordReady ? 'done' : ($completed ? 'active' : 'upcoming');
        $endState = $completed && $medicalRecordReady ? 'done' : 'upcoming';

        $states = [$bookingState, $symptomState, $vitalsState, $queueState, $consultationState, $medicineState, $endState];
        $progressIndexes = [];
        foreach ($states as $index => $state) {
            if (in_array($state, ['active', 'done'], true)) {
                $progressIndexes[] = $index;
            }
        }
        $journeyPercent = $progressIndexes
            ? (int) round((max($progressIndexes) / (count($states) - 1)) * 100)
            : 0;

        return [
            'paid' => $paid,
            'queueNumber' => $queue?->queue_number,
            'queueStatus' => $queueStatus,
            'patientsAhead' => $patientsAhead,
            'nowServing' => $nowServing?->queue_number ?? '-',
            'nowServingRoom' => $nowServing?->room,
            'statusText' => match (true) {
                ! $paid => 'Complete your booking payment',
                $queueStatus === 'awaiting_scan' => 'Ready for clinic check-in',
                $completed && $medicalRecordReady => 'Visit complete',
                $completed => 'Consultation complete · record preparing',
                $inConsultation => 'Consultation in progress',
                default => 'Waiting in queue',
            },
            'bookingState' => $bookingState,
            'bookingDetail' => $paid ? 'Payment confirmed' : 'Payment required',
            'bookingEta' => $paid ? 'Confirmed' : 'Complete now',
            'symptomState' => $symptomState,
            'symptomDetail' => $symptomCount > 0 ? $symptomCount . ' item' . ($symptomCount === 1 ? '' : 's') . ' shared' : 'Pre-check needed',
            'vitalsState' => $vitalsState,
            'vitalsDetail' => match (true) {
                ! $paid => 'Available after payment',
                $inConsultation || $completed => 'Measurements are not recorded for this visit',
                $checkedIn => 'Complete at the clinic station',
                default => 'Complete when you arrive',
            },
            'vitalsEta' => $inConsultation || $completed ? 'Not recorded' : ($checkedIn ? 'At clinic' : ($paid ? 'On arrival' : 'At clinic')),
            'queueState' => $queueState,
            'queueDetail' => match (true) {
                ! $paid => 'Waiting for payment',
                $queueStatus === 'awaiting_scan' => 'Show your booking QR',
                $queue?->queue_number => 'Queue ' . $queue->queue_number,
                default => 'Queue number pending',
            },
            'queueEta' => match (true) {
                ! $paid => 'Not ready',
                $queueStatus === 'awaiting_scan' => 'At check-in',
                $queueStatus === 'waiting' => $patientsAhead . ' ahead',
                $inConsultation => 'Your turn',
                $completed => 'Finished',
                default => 'Pending',
            },
            'consultationState' => $consultationState,
            'consultationDetail' => $completed ? 'Consultation complete' : ($inConsultation ? 'Doctor is with you' : 'Based on live queue'),
            'medicineState' => $medicineState,
            'medicineDetail' => $medicalRecordReady ? 'Prescription and report ready' : ($completed ? 'Record being prepared' : 'After consultation'),
            'endState' => $endState,
            'endDetail' => $endState === 'done' ? 'Your visit is complete' : 'After medicine collection',
            'endEta' => $endState === 'done' ? 'Complete' : 'Last checkpoint',
            'journeyPercent' => $journeyPercent,
            'consultationEta' => $consultationEta,
            'medicineEta' => $medicineEta,
            'queueHint' => match (true) {
                ! $paid => 'Complete payment to confirm your visit. Your symptom pre-check is saved with this booking.',
                $queueStatus === 'awaiting_scan' => 'When you arrive, show your saved QR at the clinic camera. Check-in assigns your queue number.',
                $completed && $medicalRecordReady => 'Your visit and medical record are complete. Open Medical Records to view your prescription and care notes.',
                $completed => 'Your consultation is complete. Your medical record is being prepared.',
                $inConsultation => 'The doctor has called your queue number. Your visit is now in consultation.',
                default => $patientsAhead === 0
                    ? ($nowServing ? 'You are next after ' . $nowServing->queue_number . '.' : 'You are up next; no patient is being served right now.')
                    : $patientsAhead . ' patient' . ($patientsAhead === 1 ? '' : 's') . ' ahead. The estimate updates as the doctor calls each next patient.',
            },
        ];
    }
}
