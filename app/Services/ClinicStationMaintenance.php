<?php

namespace App\Services;

use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class ClinicStationMaintenance
{
    /** Release yesterday's scanner patient without disturbing today's sensor session. */
    public function resetPreviousDay(?object $station = null): bool
    {
        $station ??= DB::table('iot_stations')->where('id', 1)->first();
        if (! $station || $station->sensor_active) {
            return false;
        }

        if ($station->appointment_id && $station->scanned_at
            && substr((string) $station->scanned_at, 0, 10) >= today()->toDateString()) {
            return false;
        }

        $visitDate = $station->appointment_id
            ? Appointment::whereKey($station->appointment_id)->value('appointment_date')
            : null;
        $staleVisit = $station->appointment_id && (! $visitDate || substr((string) $visitDate, 0, 10) < today()->toDateString());
        $staleEmptyStation = ! $station->appointment_id && $station->status !== 'ready'
            && $station->scanned_at && substr((string) $station->scanned_at, 0, 10) < today()->toDateString();

        if (! $staleVisit && ! $staleEmptyStation) {
            return false;
        }

        return DB::table('iot_stations')->where('id', 1)
            ->where('appointment_id', $station->appointment_id)
            ->where('sensor_active', false)
            ->update([
                'appointment_id' => null,
                'sensor_active' => false,
                'camera_active' => false,
                'qr_visible' => false,
                'status' => 'ready',
                'scanned_at' => null,
                'measured_at' => null,
                'updated_at' => now(),
            ]) > 0;
    }
}
